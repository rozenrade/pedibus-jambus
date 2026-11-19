<?php

namespace App\Controller\Admin;

use App\Entity\Album;
use App\Form\AlbumType;
use App\Repository\AlbumRepository;
use Doctrine\ORM\EntityManagerInterface;
use Psr\Log\LoggerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Annotation\Route;
use Vich\UploaderBundle\Mapping\PropertyMappingFactory;
use Vich\UploaderBundle\Storage\StorageInterface;

#[Route('/admin/albums')]
class AlbumController extends AbstractController
{
    #[Route('/', name: 'admin_album_index', methods: ['GET'])]
    public function index(EntityManagerInterface $em, Request $request, AlbumRepository $albumRepository): Response
    {
        # Sécurité utilisateur & remember me token
        if (!$this->isGranted('ROLE_ADMIN')) {
            return $this->redirectToRoute('app_home');
        }

        // $albums = $em->getRepository(Album::class)->findBy([], ['createdAt' => 'DESC']);

        $filter = $request->query->get('filter', 'all');
        $sort = $request->query->get('sort', 'recent');

        $albums = $albumRepository->findFiltered($filter, $sort);

        return $this->render('admin/album/index.html.twig', [
            'albums' => $albums,
            'currentFilter' => $filter,
            'currentSort' => $sort,
        ]);
    }

    #[Route('/new', name: 'admin_album_new', methods: ['GET', 'POST'])]
    public function new(Request $request, EntityManagerInterface $em): Response
    {
        if (!$this->isGranted('ROLE_ADMIN')) {
            return $this->redirectToRoute('app_home');
        }

        $album = new Album();
        $form = $this->createForm(AlbumType::class, $album);

        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $em->persist($album);
            $em->flush();

            $this->addFlash('success', 'Votre album a bien été créé !');

            return $this->redirectToRoute('admin_album_index');
        }

        return $this->render('admin/album/new.html.twig', [
            'album' => $album,
            'form' => $form->createView(),
        ]);
    }

    #[Route('/{id}', name: 'admin_album_show', methods: ['GET'], requirements: ['id' => '\d+'])]
    public function show(Album $album): Response
    {
        if (!$this->isGranted('ROLE_ADMIN')) {
            return $this->redirectToRoute('app_home');
        }

        return $this->render('admin/album/show.html.twig', [
            'album' => $album,
        ]);
    }

    #[Route('/{id}/edit', name: 'admin_album_edit', methods: ['GET', 'POST'], requirements: ['id' => '\d+'])]
    public function edit(Request $request, Album $album, EntityManagerInterface $em): Response
    {
        if (!$this->isGranted('ROLE_ADMIN')) {
            return $this->redirectToRoute('app_home');
        }

        $form = $this->createForm(AlbumType::class, $album);

        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $em->flush();

            $this->addFlash('success', 'Les modifications ont bien été enregistrées.');

            return $this->redirectToRoute('admin_album_show', [
                'id' => $album->getId(),
            ]);
        }

        return $this->render('admin/album/edit.html.twig', [
            'album' => $album,
            'form' => $form->createView(),
        ]);
    }

    #[Route('/{id}/cover/delete', name: 'admin_album_delete_cover', methods: ['POST'], requirements: ['id' => '\d+'])]
    public function deleteCover(
        Request $request,
        Album $album,
        EntityManagerInterface $em,
        PropertyMappingFactory $mappingFactory,
        StorageInterface $storage,
        LoggerInterface $logger
    ): Response {
        if (!$this->isGranted('ROLE_ADMIN')) {
            return $this->redirectToRoute('app_home');
        }

        $editRoute = ['id' => $album->getId()];

        if (!$this->isCsrfTokenValid('delete-album-cover-' . $album->getId(), $request->request->get('_token'))) {
            $this->addFlash('error', "La demande de suppression de l'image est invalide.");

            return $this->redirectToRoute('admin_album_edit', $editRoute);
        }

        if (!$album->getCoverImage()) {
            $this->addFlash('error', "Cet album n'a pas d'image à supprimer.");

            return $this->redirectToRoute('admin_album_edit', $editRoute);
        }

        $mapping = $mappingFactory->fromField($album, 'coverImageFile');
        if (null === $mapping) {
            throw new \LogicException('No VichUploader mapping found for Album::coverImageFile.');
        }

        try {
            $removed = $storage->remove($album, $mapping);
        } catch (\Exception $exception) {
            $logger->error('Unable to delete album cover.', [
                'album_id' => $album->getId(),
                'exception' => $exception,
            ]);
            $this->addFlash('error', "L'image n'a pas pu être supprimée.");

            return $this->redirectToRoute('admin_album_edit', $editRoute);
        }

        if (!$removed) {
            $logger->error('VichUploader did not remove the album cover.', [
                'album_id' => $album->getId(),
            ]);
            $this->addFlash('error', "L'image n'a pas pu être supprimée.");

            return $this->redirectToRoute('admin_album_edit', $editRoute);
        }

        $mapping->erase($album);
        $em->flush();

        $this->addFlash('success', "L'image a été supprimée avec succès");

        return $this->redirectToRoute('admin_album_edit', $editRoute);
    }

    #[Route('/{id}/delete', name: 'admin_album_delete', methods: ['GET', 'POST'], requirements: ['id' => '\d+'])]
    public function delete(Request $request, Album $album, EntityManagerInterface $em, AlbumRepository $albumRepository): Response
    {
        if (!$this->isGranted('ROLE_ADMIN')) {
            return $this->redirectToRoute('app_home');
        }

        $photoCount = $albumRepository->countPhotos($album->getId());
        if ($request->isMethod('POST')) {
            $submittedToken = $request->request->get('_token');

            if ($this->isCsrfTokenValid('delete-album-' . $album->getId(), $submittedToken)) {
                $em->remove($album);
                $em->flush();

                $this->addFlash('success', "L'album ainsi que ses photos ont bien été supprimées.");

                return $this->redirectToRoute('admin_album_index');
            }
        }

        return $this->render('admin/album/delete.html.twig', [
            'album' => $album,
            'photoCount' => $photoCount,
        ]);
    }

    #[Route('/{id}/stats', name: 'admin_album_stats', methods: ['GET'], requirements: ['id' => '\d+'])]
    public function stats(Album $album): Response
    {
        if (!$this->isGranted('ROLE_ADMIN')) {
            return $this->redirectToRoute('app_home');
        }

        $photoCount = $album->getPhotos()->count();
        $lastPhoto = $photoCount > 0 ? $album->getPhotos()->last() : null;

        return $this->render('admin/album/stats.html.twig', [
            'album' => $album,
            'photo_count' => $photoCount,
            'last_photo_date' => $lastPhoto ? $lastPhoto->getUpdatedAt() : null,
        ]);
    }

    #[Route('/{id}/toggle-visibility', name: 'admin_album_toggle_visibility', methods: ['POST'], requirements: ['id' => '\d+'])]
    public function toggleVisibility(Request $request, Album $album, EntityManagerInterface $em): Response
    {
        if (!$this->isGranted('ROLE_ADMIN')) {
            return $this->redirectToRoute('app_home');
        }

        if ($this->isCsrfTokenValid('toggle-visibility-' . $album->getId(), $request->request->get('_token'))) {
            $album->setIsPublic(!$album->isPublic());
            $em->flush();

            $status = $album->isPublic() ? 'public' : 'privé';

            $this->addFlash('success', "L'album est maintenant {$status}.");
        }

        return $this->redirectToRoute('admin_album_show', [
            'id' => $album->getId(),
        ]);
    }

    #[Route('/{id}/set-cover-from-photo/{photoId}', name: 'admin_album_set_cover_from_photo', methods: ['POST'], requirements: ['id' => '\d+', 'photoId' => '\d+'])]
    public function setCoverFromPhoto(Request $request, Album $album, EntityManagerInterface $em, int $photoId): Response
    {
        if (!$this->isGranted('ROLE_ADMIN')) {
            return $this->redirectToRoute('app_home');
        }

        if ($this->isCsrfTokenValid('set-cover-' . $album->getId(), $request->request->get('_token'))) {
            $photo = $em->getRepository(\App\Entity\Photo::class)->find($photoId);

            if ($photo && $photo->getAlbum() === $album) {
                $photoPath = $this->getParameter('kernel.project_dir') . '/public/uploads/photos/' . $photo->getImageName();
                $coverPath = $this->getParameter('kernel.project_dir') . '/public/uploads/albums/covers/album-' . $album->getId() . '-cover.jpg';

                if (file_exists($photoPath)) {
                    copy($photoPath, $coverPath);

                    $album->setCoverImage('album-' . $album->getId() . '-cover.jpg');

                    $em->flush();

                    $this->addFlash('success', 'Photo définie comme couverture de l\'album.');
                }
            }
        }

        return $this->redirectToRoute('admin_album_show', [
            'id' => $album->getId(),
        ]);
    }

    #[Route('/{id}/photos/reorder', name: 'admin_album_photos_reorder', methods: ['POST'], requirements: ['id' => '\d+'])]
    public function reorderPhotos(Request $request, Album $album, EntityManagerInterface $em): JsonResponse
    {
        if (!$this->isGranted('ROLE_ADMIN')) {
            return new JsonResponse(['success' => false, 'message' => 'Accès refusé'], 403);
        }

        $data = json_decode($request->getContent(), true);

        if (!$this->isCsrfTokenValid('reorder-photos-' . $album->getId(), $data['_token'] ?? '')) {
            return new JsonResponse(['success' => false, 'message' => 'Token invalide'], 403);
        }

        $orderedIds = $data['order'] ?? [];

        foreach ($orderedIds as $index => $photoId) {
            $photo = $em->getRepository(\App\Entity\Photo::class)->find($photoId);

            if ($photo && $photo->getAlbum() === $album) {
                $photo->setPosition($index);
            }
        }

        $em->flush();

        return new JsonResponse(['success' => true]);
    }
}
