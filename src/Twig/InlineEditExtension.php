<?php

namespace App\Twig;

use App\Entity\Member;
use App\Service\PageContentProvider;
use Symfony\Bundle\SecurityBundle\Security;
use Symfony\Component\Routing\Generator\UrlGeneratorInterface;
use Twig\Extension\AbstractExtension;
use Twig\TwigFunction;

class InlineEditExtension extends AbstractExtension
{
    private const TAGS = ['span', 'p', 'h1', 'h2', 'h3', 'h4', 'div', 'li'];
    private const MEMBER_FIELDS = ['name', 'role', 'phone', 'email', 'quote'];

    public function __construct(
        private PageContentProvider $provider,
        private Security $security,
        private UrlGeneratorInterface $urls
    ) {
    }

    public function getFunctions(): array
    {
        return [
            new TwigFunction('editable', [$this, 'editable'], ['is_safe' => ['html']]),
            new TwigFunction('member_editable', [$this, 'memberEditable'], ['is_safe' => ['html']]),
        ];
    }

    /**
     * Texte libre de la page : valeur en BDD si elle existe, sinon le texte par défaut.
     */
    public function editable(string $key, string $default, string $tag = 'span', string $class = '', bool $multiline = false): string
    {
        return $this->render(
            $tag,
            $class,
            $this->provider->get($key, $default),
            $this->urls->generate('admin_inline_content'),
            ['key' => $key],
            $multiline,
            'Cliquez pour écrire'
        );
    }

    /**
     * Champ d'un membre (nom, rôle, téléphone...).
     */
    public function memberEditable(Member $member, string $field, string $tag = 'span', string $class = '', string $placeholder = 'Cliquez pour écrire'): string
    {
        if (!in_array($field, self::MEMBER_FIELDS, true)) {
            throw new \InvalidArgumentException(sprintf('Champ membre inconnu : %s', $field));
        }

        $value = (string) match ($field) {
            'name' => $member->getName(),
            'role' => $member->getRole(),
            'phone' => $member->getPhone(),
            'email' => $member->getEmail(),
            'quote' => $member->getQuote(),
        };

        // Un visiteur ne voit jamais un champ vide
        if ($value === '' && !$this->security->isGranted('ROLE_ADMIN')) {
            return '';
        }

        return $this->render(
            $tag,
            $class,
            $value,
            $this->urls->generate('admin_inline_member_field', ['id' => $member->getId()]),
            ['field' => $field],
            $field === 'quote',
            $placeholder
        );
    }

    private function render(string $tag, string $class, string $value, string $url, array $extra, bool $multiline, string $placeholder): string
    {
        if (!in_array($tag, self::TAGS, true)) {
            $tag = 'span';
        }

        $e = static fn (string $s): string => htmlspecialchars($s, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');

        $attrs = 'class="' . $e($class) . '"';

        // Les attributs d'édition ne sont générés que pour un admin
        if ($this->security->isGranted('ROLE_ADMIN')) {
            $attrs .= ' data-editable'
                . ' data-url="' . $e($url) . '"'
                . ' data-extra="' . $e((string) json_encode($extra)) . '"'
                . ' data-placeholder="' . $e($placeholder) . '"'
                . ($multiline ? ' data-multiline' : '');
        }

        return sprintf('<%1$s %2$s>%3$s</%1$s>', $tag, $attrs, $e($value));
    }
}