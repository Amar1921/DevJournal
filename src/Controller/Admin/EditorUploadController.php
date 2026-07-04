<?php

// src/Controller/Admin/EditorUploadController.php
namespace App\Controller\Admin;

use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\{JsonResponse, Request};
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;
use Symfony\Component\String\Slugger\SluggerInterface;

#[Route('/admin/editor')]
#[IsGranted('ROLE_ADMIN')]
class EditorUploadController extends AbstractController
{
    #[Route('/upload-image', name: 'admin_editor_upload', methods: ['POST'])]
    public function upload(Request $request, SluggerInterface $slugger): JsonResponse
    {
        // TinyMCE envoie le fichier sous la clé "file"
        $file = $request->files->get('file');

        if (!$file) {
            return new JsonResponse(['error' => 'Aucun fichier reçu.'], 400);
        }

        // Validation : type + taille
        $allowed = ['image/jpeg', 'image/png', 'image/webp', 'image/gif'];
        if (!in_array($file->getMimeType(), $allowed, true)) {
            return new JsonResponse(['error' => 'Format non autorisé.'], 415);
        }
        if ($file->getSize() > 4 * 1024 * 1024) {
            return new JsonResponse(['error' => 'Image trop lourde (max 4 Mo).'], 413);
        }

        $dir = $this->getParameter('kernel.project_dir') . '/public/uploads/content';
        if (!is_dir($dir)) {
            mkdir($dir, 0775, true);
        }

        $original = pathinfo($file->getClientOriginalName(), PATHINFO_FILENAME);
        $safe = $slugger->slug(strtolower($original));
        $filename = sprintf('%s-%s.%s', $safe, uniqid(), $file->guessExtension());

        try {
            $file->move($dir, $filename);
        } catch (\Throwable $e) {
            return new JsonResponse(['error' => 'Échec de l’enregistrement.'], 500);
        }

        // TinyMCE attend impérativement un JSON { "location": "url" }
        return new JsonResponse([
            'location' => '/uploads/content/' . $filename,
        ]);
    }
}
