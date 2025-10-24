<?php

namespace App\Controller\Api;

use App\Entity\KYCDocument;
use App\Entity\User;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\File\UploadedFile;
use Symfony\Component\Routing\Annotation\Route;
use Symfony\Bundle\SecurityBundle\Security;
use Symfony\Component\Validator\Validator\ValidatorInterface;
use App\Service\FileUploader;

#[Route('/api/kyc')]
class KYCDocumentController extends AbstractController
{
    private EntityManagerInterface $entityManager;
    private Security $security;
    private ValidatorInterface $validator;
    private FileUploader $fileUploader;

    public function __construct(
        EntityManagerInterface $entityManager,
        Security $security,
        ValidatorInterface $validator,
        FileUploader $fileUploader
    ) {
        $this->entityManager = $entityManager;
        $this->security = $security;
        $this->validator = $validator;
        $this->fileUploader = $fileUploader;
    }

    #[Route('/documents', name: 'api_kyc_documents_list', methods: ['GET'])]
    public function listDocuments(Request $request): JsonResponse
    {
        $this->denyAccessUnlessGranted('ROLE_USER');
        
        $user = $this->security->getUser();
        $isAdmin = $this->isGranted('ROLE_ADMIN');
        
        $page = $request->query->getInt('page', 1);
        $limit = $request->query->getInt('limit', 10);
        $status = $request->query->get('status');
        $userId = $request->query->get('user_id');
        $type = $request->query->get('type');
        
        $queryBuilder = $this->entityManager->createQueryBuilder()
            ->select('d')
            ->from(KYCDocument::class, 'd')
            ->orderBy('d.updatedAt', 'DESC');
        
        // Les administrateurs peuvent voir tous les documents, les utilisateurs ne voient que les leurs
        if (!$isAdmin) {
            $queryBuilder->andWhere('d.user = :user')
                ->setParameter('user', $user);
        } elseif ($userId) {
            // Filtrage par utilisateur pour les administrateurs
            $targetUser = $this->entityManager->getRepository(User::class)->find($userId);
            if ($targetUser) {
                $queryBuilder->andWhere('d.user = :user')
                    ->setParameter('user', $targetUser);
            }
        }
        
        if ($status) {
            $queryBuilder->andWhere('d.status = :status')
                ->setParameter('status', $status);
        }
        
        if ($type) {
            $queryBuilder->andWhere('d.type = :type')
                ->setParameter('type', $type);
        }
        
        $total = (clone $queryBuilder)->select('COUNT(d.id)')->getQuery()->getSingleScalarResult();
        
        $documents = $queryBuilder->setFirstResult(($page - 1) * $limit)
            ->setMaxResults($limit)
            ->getQuery()
            ->getResult();
        
        return $this->json([
            'success' => true,
            'data' => array_map([$this, 'serializeDocument'], $documents),
            'meta' => [
                'total' => (int) $total,
                'page' => $page,
                'limit' => $limit,
                'pages' => ceil($total / $limit),
            ],
        ]);
    }

    #[Route('/documents', name: 'api_kyc_documents_upload', methods: ['POST'])]
    public function uploadDocument(Request $request): JsonResponse
    {
        $this->denyAccessUnlessGranted('ROLE_USER');
        
        $user = $this->security->getUser();
        
        // Vérifier si le fichier a été téléchargé
        /** @var UploadedFile $uploadedFile */
        $uploadedFile = $request->files->get('file');
        
        if (!$uploadedFile) {
            return $this->json([
                'success' => false,
                'message' => 'Aucun fichier n\'a été téléchargé',
            ], 400);
        }
        
        // Valider le type de fichier
        $allowedMimeTypes = [
            'application/pdf',
            'image/jpeg',
            'image/png',
            'image/jpg',
        ];
        
        if (!in_array($uploadedFile->getMimeType(), $allowedMimeTypes)) {
            return $this->json([
                'success' => false,
                'message' => 'Type de fichier non autorisé. Formats acceptés : PDF, JPG, PNG',
            ], 400);
        }
        
        // Valider la taille du fichier (max 5 Mo)
        $maxSize = 5 * 1024 * 1024; // 5 Mo
        if ($uploadedFile->getSize() > $maxSize) {
            return $this->json([
                'success' => false,
                'message' => 'Le fichier est trop volumineux. Taille maximale : 5 Mo',
            ], 400);
        }
        
        // Créer un nouveau document KYC
        $document = new KYCDocument();
        $document->setUser($user);
        $document->setType($request->request->get('type', 'identity'));
        $document->setStatus('pending');
        $document->setNotes($request->request->get('notes'));
        $document->setCreatedAt(new \DateTimeImmutable());
        $document->setUpdatedAt(new \DateTimeImmutable());
        
        // Valider le document
        $errors = $this->validator->validate($document);
        if (count($errors) > 0) {
            return $this->json([
                'success' => false,
                'errors' => $this->formatValidationErrors($errors),
            ], 400);
        }
        
        // Générer un nom de fichier unique
        $originalFilename = pathinfo($uploadedFile->getClientOriginalName(), PATHINFO_FILENAME);
        $safeFilename = $this->slugger->slug($originalFilename);
        $newFilename = $safeFilename.'-'.uniqid().'.'.$uploadedFile->guessExtension();
        
        try {
            // Déplacer le fichier vers le dossier de stockage
            $uploadedFile->move(
                $this->getUploadsDirectory(),
                $newFilename
            );
            
            // Enregistrer les informations du fichier
            $document->setOriginalFilename($uploadedFile->getClientOriginalName());
            $document->setStoredFilename($newFilename);
            $document->setMimeType($uploadedFile->getMimeType());
            $document->setFileSize($uploadedFile->getSize());
            
            $this->entityManager->persist($document);
            $this->entityManager->flush();
            
            // Désactiver les autres documents du même type si nécessaire
            if ($document->getType() === 'identity') {
                $this->deactivateOtherDocuments($document);
            }
            
            return $this->json([
                'success' => true,
                'data' => $this->serializeDocument($document),
                'message' => 'Document téléchargé avec succès',
            ], 201);
            
        } catch (\Exception $e) {
            return $this->json([
                'success' => false,
                'message' => 'Une erreur est survenue lors du téléchargement du fichier',
                'error' => $e->getMessage(),
            ], 500);
        }
    }

    #[Route('/documents/{id}', name: 'api_kyc_documents_show', methods: ['GET'])]
    public function showDocument(KYCDocument $document): JsonResponse
    {
        $this->denyAccessUnlessGranted('VIEW', $document);
        
        return $this->json([
            'success' => true,
            'data' => $this->serializeDocument($document, true),
        ]);
    }

    #[Route('/documents/{id}', name: 'api_kyc_documents_update', methods: ['PUT'])]
    public function updateDocument(KYCDocument $document, Request $request): JsonResponse
    {
        $this->denyAccessUnlessGranted('EDIT', $document);
        
        $data = json_decode($request->getContent(), true);
        
        if (isset($data['status'])) {
            // Seuls les administrateurs peuvent modifier le statut
            $this->denyAccessUnlessGranted('ROLE_ADMIN');
            
            $validStatuses = ['pending', 'approved', 'rejected', 'expired'];
            if (in_array($data['status'], $validStatuses)) {
                $document->setStatus($data['status']);
                
                // Si le document est approuvé, désactiver les autres documents du même type
                if ($data['status'] === 'approved' && $document->getType() === 'identity') {
                    $this->deactivateOtherDocuments($document);
                }
            }
        }
        
        if (isset($data['notes'])) {
            $document->setNotes($data['notes']);
        }
        
        if (isset($data['metadata']) && is_array($data['metadata'])) {
            $document->setMetadata($data['metadata']);
        }
        
        $document->setUpdatedAt(new \DateTimeImmutable());
        
        $errors = $this->validator->validate($document);
        if (count($errors) > 0) {
            return $this->json([
                'success' => false,
                'errors' => $this->formatValidationErrors($errors),
            ], 400);
        }
        
        $this->entityManager->flush();
        
        return $this->json([
            'success' => true,
            'data' => $this->serializeDocument($document, true),
            'message' => 'Document mis à jour avec succès',
        ]);
    }

    #[Route('/documents/{id}', name: 'api_kyc_documents_delete', methods: ['DELETE'])]
    public function deleteDocument(KYCDocument $document): JsonResponse
    {
        $this->denyAccessUnlessGranted('DELETE', $document);
        
        // Supprimer le fichier physique
        $filePath = $this->getUploadsDirectory().'/'.$document->getStoredFilename();
        if (file_exists($filePath)) {
            unlink($filePath);
        }
        
        $this->entityManager->remove($document);
        $this->entityManager->flush();
        
        return $this->json([
            'success' => true,
            'message' => 'Document supprimé avec succès',
        ]);
    }

    #[Route('/status', name: 'api_kyc_status', methods: ['GET'])]
    public function getKYCStatus(): JsonResponse
    {
        $user = $this->security->getUser();
        $isAdmin = $this->isGranted('ROLE_ADMIN');
        
        // Récupérer les documents KYC de l'utilisateur
        $documents = $this->entityManager->getRepository(KYCDocument::class)
            ->findBy(['user' => $user], ['type' => 'ASC']);
        
        // Vérifier si l'utilisateur a complété son profil KYC
        $requiredDocuments = [
            'identity' => false,
            'proof_of_address' => false,
            'company_registration' => false, // Pour les vendeurs
        ];
        
        $status = 'not_started';
        $missingDocuments = [];
        $pendingDocuments = [];
        $rejectedDocuments = [];
        $approvedDocuments = [];
        
        foreach ($documents as $document) {
            $type = $document->getType();
            
            if ($document->getStatus() === 'approved') {
                $requiredDocuments[$type] = true;
                $approvedDocuments[] = $type;
            } elseif ($document->getStatus() === 'pending') {
                $pendingDocuments[] = $type;
            } elseif ($document->getStatus() === 'rejected') {
                $rejectedDocuments[] = $type;
            }
        }
        
        // Déterminer le statut global
        $hasPending = !empty($pendingDocuments);
        $hasRejected = !empty($rejectedDocuments);
        $hasAllRequired = true;
        
        foreach ($requiredDocuments as $docType => $hasDoc) {
            if (!$hasDoc && $this->isDocumentRequired($user, $docType)) {
                $hasAllRequired = false;
                $missingDocuments[] = $docType;
            }
        }
        
        if ($hasAllRequired && !$hasPending && !$hasRejected) {
            $status = 'verified';
        } elseif ($hasRejected) {
            $status = 'rejected';
        } elseif ($hasPending) {
            $status = 'pending';
        } elseif (!empty($missingDocuments)) {
            $status = 'incomplete';
        }
        
        return $this->json([
            'success' => true,
            'data' => [
                'status' => $status,
                'verified' => $status === 'verified',
                'missing_documents' => $missingDocuments,
                'pending_documents' => $pendingDocuments,
                'rejected_documents' => $rejectedDocuments,
                'approved_documents' => $approvedDocuments,
                'documents' => array_map([$this, 'serializeDocument'], $documents),
            ],
        ]);
    }
    
    private function isDocumentRequired(User $user, string $documentType): bool
    {
        // Logique pour déterminer si un document est requis pour cet utilisateur
        if ($documentType === 'company_registration') {
            return $this->isGranted('ROLE_SELLER', $user);
        }
        
        // Les documents d'identité et de preuve d'adresse sont toujours requis
        return in_array($documentType, ['identity', 'proof_of_address']);
    }
    
    private function deactivateOtherDocuments(KYCDocument $document): void
    {
        // Désactive les autres documents du même type pour cet utilisateur
        $otherDocuments = $this->entityManager->getRepository(KYCDocument::class)
            ->createQueryBuilder('d')
            ->where('d.user = :user')
            ->andWhere('d.type = :type')
            ->andWhere('d.id != :id')
            ->setParameter('user', $document->getUser())
            ->setParameter('type', $document->getType())
            ->setParameter('id', $document->getId())
            ->getQuery()
            ->getResult();
        
        foreach ($otherDocuments as $otherDoc) {
            $otherDoc->setStatus('expired');
            $otherDoc->setUpdatedAt(new \DateTimeImmutable());
        }
        
        $this->entityManager->flush();
    }
    
    private function getUploadsDirectory(): string
    {
        // Créer le répertoire s'il n'existe pas
        $uploadDir = $this->uploadsDirectory . '/kyc_documents';
        if (!file_exists($uploadDir)) {
            mkdir($uploadDir, 0777, true);
        }
        
        return $uploadDir;
    }
    
    private function serializeDocument(KYCDocument $document, bool $detailed = false): array
    {
        $data = [
            'id' => $document->getId(),
            'type' => $document->getType(),
            'type_label' => $this->getDocumentTypeLabel($document->getType()),
            'status' => $document->getStatus(),
            'status_label' => $this->getStatusLabel($document->getStatus()),
            'original_filename' => $document->getOriginalFilename(),
            'file_size' => $document->getFileSize(),
            'file_size_formatted' => $this->formatFileSize($document->getFileSize()),
            'mime_type' => $document->getMimeType(),
            'download_url' => $this->generateUrl('api_kyc_documents_download', ['id' => $document->getId()]),
            'created_at' => $document->getCreatedAt() ? $document->getCreatedAt()->format('Y-m-d\TH:i:sP') : null,
            'updated_at' => $document->getUpdatedAt() ? $document->getUpdatedAt()->format('Y-m-d\TH:i:sP') : null,
            'user' => [
                'id' => $document->getUser()->getId(),
                'email' => $document->getUser()->getEmail(),
                'full_name' => $document->getUser()->getFullName(),
            ],
        ];
        
        if ($detailed) {
            $data['notes'] = $document->getNotes();
            $data['metadata'] = $document->getMetadata();
            $data['reviewed_by'] = $document->getReviewedBy() ? [
                'id' => $document->getReviewedBy()->getId(),
                'email' => $document->getReviewedBy()->getEmail(),
                'full_name' => $document->getReviewedBy()->getFullName(),
            ] : null;
            $data['reviewed_at'] = $document->getReviewedAt() ? $document->getReviewedAt()->format('Y-m-d\TH:i:sP') : null;
        }
        
        return $data;
    }
    
    private function getDocumentTypeLabel(string $type): string
    {
        $types = [
            'identity' => 'Pièce d\'identité',
            'proof_of_address' => 'Justificatif de domicile',
            'company_registration' => 'Extrait K-bis',
            'tax_notice' => 'Avis d\'imposition',
            'bank_details' => 'RIB/IBAN',
            'other' => 'Autre document',
        ];
        
        return $types[$type] ?? ucfirst(str_replace('_', ' ', $type));
    }
    
    private function getStatusLabel(string $status): string
    {
        $statuses = [
            'pending' => 'En attente',
            'approved' => 'Approuvé',
            'rejected' => 'Rejeté',
            'expired' => 'Expiré',
        ];
        
        return $statuses[$status] ?? ucfirst($status);
    }
    
    private function formatFileSize(int $bytes): string
    {
        $units = ['o', 'Ko', 'Mo', 'Go', 'To'];
        $bytes = max($bytes, 0);
        $pow = floor(($bytes ? log($bytes) : 0) / log(1024));
        $pow = min($pow, count($units) - 1);
        $bytes /= (1 << (10 * $pow));
        
        return round($bytes, 2) . ' ' . $units[$pow];
    }
    
    private function formatValidationErrors($errors): array
    {
        $formattedErrors = [];
        foreach ($errors as $error) {
            $formattedErrors[$error->getPropertyPath()] = $error->getMessage();
        }
        return $formattedErrors;
    }
}
