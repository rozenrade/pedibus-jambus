<?php

namespace App\Controller\Admin;

use App\Entity\Member;
use App\Entity\PageContent;
use App\Repository\MemberRepository;
use App\Repository\PageContentRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Routing\Annotation\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;
use Symfony\Component\Validator\Constraints as Assert;
use Symfony\Component\Validator\Validator\ValidatorInterface;

#[Route('/admin/inline')]
#[IsGranted('ROLE_ADMIN')]
class InlineEditController extends AbstractController
{
    private const MEMBER_FIELDS = ['name', 'role', 'phone', 'email', 'quote'];

    #[Route('/content', name: 'admin_inline_content', methods: ['POST'])]
    public function content(Request $request, EntityManagerInterface $em, PageContentRepository $repository): JsonResponse
    {
        $data = $this->readJson($request);
        if ($data === null) {
            return $this->error('Session expirée, rechargez la page.', 403);
        }

        $key = (string) ($data['key'] ?? '');
        $value = trim((string) ($data['value'] ?? ''));

        if (!preg_match('/^[a-z0-9_.\-]{1,100}$/', $key) || mb_strlen($value) > 2000) {
            return $this->error('Contenu invalide.', 400);
        }

        $content = $repository->findOneBy(['contentKey' => $key]) ?? (new PageContent())->setContentKey($key);
        $content->setValue($value);

        $em->persist($content);
        $em->flush();

        return new JsonResponse(['success' => true]);
    }

    #[Route('/member/{id}/field', name: 'admin_inline_member_field', methods: ['POST'], requirements: ['id' => '\d+'])]
    public function memberField(Request $request, Member $member, EntityManagerInterface $em): JsonResponse
    {
        $data = $this->readJson($request);
        if ($data === null) {
            return $this->error('Session expirée, rechargez la page.', 403);
        }

        $field = $data['field'] ?? null;
        $value = trim((string) ($data['value'] ?? ''));

        if (!in_array($field, self::MEMBER_FIELDS, true) || mb_strlen($value) > 1000) {
            return $this->error('Champ invalide.', 400);
        }

        if (in_array($field, ['name', 'role'], true) && $value === '') {
            return $this->error('Ce champ ne peut pas être vide.', 422);
        }

        match ($field) {
            'name' => $member->setName($value),
            'role' => $member->setRole($value),
            'phone' => $member->setPhone($value ?: null),
            'email' => $member->setEmail($value ?: null),
            'quote' => $member->setQuote($value ?: null),
        };

        $em->flush();

        return new JsonResponse(['success' => true]);
    }

    #[Route('/member/{id}/photo', name: 'admin_inline_member_photo', methods: ['POST'], requirements: ['id' => '\d+'])]
    public function memberPhoto(Request $request, Member $member, EntityManagerInterface $em, ValidatorInterface $validator): JsonResponse
    {
        if (!$this->isCsrfTokenValid('inline-edit', (string) $request->request->get('_token'))) {
            return $this->error('Session expirée, rechargez la page.', 403);
        }

        $file = $request->files->get('photo');
        if (!$file) {
            return $this->error('Aucun fichier reçu.', 400);
        }

        $violations = $validator->validate($file, new Assert\Image(
            maxSize: '5M',
            mimeTypes: ['image/jpeg', 'image/png', 'image/webp'],
        ));
        if (count($violations) > 0) {
            return $this->error('Image invalide (JPG, PNG ou WebP, 5 Mo maximum).', 422);
        }

        $member->setPhotoFile($file); // Vich gère le stockage et l'ancienne photo
        $em->flush();

        return new JsonResponse(['success' => true]);
    }

    #[Route('/member', name: 'admin_inline_member_create', methods: ['POST'])]
    public function memberCreate(Request $request, EntityManagerInterface $em, MemberRepository $repository): JsonResponse
    {
        $data = $this->readJson($request);
        if ($data === null) {
            return $this->error('Session expirée, rechargez la page.', 403);
        }

        $category = $data['category'] ?? null;
        if (!in_array($category, Member::CATEGORIES, true)) {
            return $this->error('Catégorie invalide.', 400);
        }

        $member = (new Member())
            ->setName('Nouveau membre')
            ->setRole('Fonction')
            ->setCategory($category)
            ->setPosition($repository->getNextPosition($category));

        $em->persist($member);
        $em->flush();

        return new JsonResponse(['success' => true]);
    }

    #[Route('/member/{id}/delete', name: 'admin_inline_member_delete', methods: ['POST'], requirements: ['id' => '\d+'])]
    public function memberDelete(Request $request, Member $member, EntityManagerInterface $em): JsonResponse
    {
        $data = $this->readJson($request);
        if ($data === null) {
            return $this->error('Session expirée, rechargez la page.', 403);
        }

        $em->remove($member); // Vich supprime aussi le fichier photo
        $em->flush();

        return new JsonResponse(['success' => true]);
    }

    private function readJson(Request $request): ?array
    {
        $data = json_decode($request->getContent(), true);

        if (!is_array($data) || !$this->isCsrfTokenValid('inline-edit', (string) ($data['_token'] ?? ''))) {
            return null;
        }

        return $data;
    }

    private function error(string $message, int $status): JsonResponse
    {
        return new JsonResponse(['success' => false, 'message' => $message], $status);
    }
}