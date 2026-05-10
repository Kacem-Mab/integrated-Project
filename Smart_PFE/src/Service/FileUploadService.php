<?php

namespace App\Service;

use Symfony\Component\HttpFoundation\File\Exception\FileException;
use Symfony\Component\HttpFoundation\File\UploadedFile;
use Symfony\Component\String\Slugger\SluggerInterface;

class FileUploadService
{
    public function __construct(
        private string $uploadsDirectory,
        private SluggerInterface $slugger
    ) {}

    public function upload(UploadedFile $file, string $subfolder = ''): array
    {
        // Verify the file is valid
        if (!$file->isValid()) {
            throw new \Exception('Invalid file upload: ' . $file->getErrorMessage());
        }
        
        // Get all file information BEFORE moving
        $originalFilename = pathinfo($file->getClientOriginalName(), PATHINFO_FILENAME);
        $clientOriginalName = $file->getClientOriginalName();
        $mimeType = $file->getMimeType() ?? 'application/octet-stream';
        
        // Get extension
        $extension = $file->getClientOriginalExtension();
        if (empty($extension)) {
            $extension = $file->guessExtension() ?? 'bin';
        }
        
        // Generate safe filename
        $safeFilename = $this->slugger->slug($originalFilename);
        $fileName = $safeFilename.'-'.uniqid().'.'.$extension;

        // Target directory
        $targetDir = $this->uploadsDirectory;
        if ($subfolder) {
            $targetDir .= '/' . trim($subfolder, '/');
            // Create directory if it doesn't exist
            if (!is_dir($targetDir)) {
                mkdir($targetDir, 0777, true);
            }
        }

        try {
            $file->move($targetDir, $fileName);
        } catch (FileException $e) {
            throw new \Exception('Failed to upload file: ' . $e->getMessage());
        }

        // Return path relative to uploads root
        $relativeDir = $subfolder ? trim($subfolder, '/') . '/' : '';
        
        return [
            'filename' => $clientOriginalName,
            'path' => $relativeDir . $fileName,
            'type' => $mimeType,
        ];
    }

    public function delete(string $filePath): void
    {
        $fullPath = $this->uploadsDirectory.'/'.$filePath;
        if (file_exists($fullPath)) {
            unlink($fullPath);
        }
    }

    public function getFullPath(string $filePath): string
    {
        return $this->uploadsDirectory.'/'.$filePath;
    }
}
