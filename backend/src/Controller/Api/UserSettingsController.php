<?php

namespace App\Controller\Api;

use App\Entity\User;
use App\Entity\UserSettings;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Routing\Annotation\Route;
use Symfony\Bundle\SecurityBundle\Security;
use Symfony\Component\Validator\Validator\ValidatorInterface;

#[Route('/api/user/settings')]
class UserSettingsController extends AbstractController
{
    private EntityManagerInterface $entityManager;
    private Security $security;
    private ValidatorInterface $validator;

    public function __construct(
        EntityManagerInterface $entityManager,
        Security $security,
        ValidatorInterface $validator
    ) {
        $this->entityManager = $entityManager;
        $this->security = $security;
        $this->validator = $validator;
    }

    #[Route('', name: 'api_user_settings_get', methods: ['GET'])]
    public function getUserSettings(): JsonResponse
    {
        $user = $this->security->getUser();
        $settings = $user->getSettings() ?? new UserSettings();
        
        return $this->json([
            'success' => true,
            'data' => $this->serializeSettings($settings),
        ]);
    }

    #[Route('', name: 'api_user_settings_update', methods: ['PUT'])]
    public function updateUserSettings(Request $request): JsonResponse
    {
        $user = $this->security->getUser();
        $settings = $user->getSettings();
        
        if (!$settings) {
            $settings = new UserSettings();
            $settings->setUser($user);
            $this->entityManager->persist($settings);
        }
        
        $data = json_decode($request->getContent(), true);
        
        // Mise à jour des préférences de notification
        if (isset($data['notification_preferences']) && is_array($data['notification_preferences'])) {
            $settings->setNotificationPreferences(array_merge(
                $settings->getNotificationPreferences() ?? [],
                $data['notification_preferences']
            ));
        }
        
        // Mise à jour des préférences d'email
        if (isset($data['email_preferences']) && is_array($data['email_preferences'])) {
            $settings->setEmailPreferences(array_merge(
                $settings->getEmailPreferences() ?? [],
                $data['email_preferences']
            ));
        }
        
        // Mise à jour des préférences de confidentialité
        if (isset($data['privacy_preferences']) && is_array($data['privacy_preferences'])) {
            $settings->setPrivacyPreferences(array_merge(
                $settings->getPrivacyPreferences() ?? [],
                $data['privacy_preferences']
            ));
        }
        
        // Mise à jour des préférences d'accessibilité
        if (isset($data['accessibility_preferences']) && is_array($data['accessibility_preferences'])) {
            $settings->setAccessibilityPreferences(array_merge(
                $settings->getAccessibilityPreferences() ?? [],
                $data['accessibility_preferences']
            ));
        }
        
        // Mise à jour des préférences de langue et de région
        if (isset($data['language'])) {
            $settings->setLanguage($data['language']);
        }
        
        if (isset($data['timezone'])) {
            $settings->setTimezone($data['timezone']);
        }
        
        if (isset($data['date_format'])) {
            $settings->setDateFormat($data['date_format']);
        }
        
        if (isset($data['time_format'])) {
            $settings->setTimeFormat($data['time_format']);
        }
        
        if (isset($data['currency'])) {
            $settings->setCurrency($data['currency']);
        }
        
        // Mise à jour des métadonnées personnalisées
        if (isset($data['metadata']) && is_array($data['metadata'])) {
            $settings->setMetadata(array_merge(
                $settings->getMetadata() ?? [],
                $data['metadata']
            ));
        }
        
        // Validation
        $errors = $this->validator->validate($settings);
        if (count($errors) > 0) {
            return $this->json([
                'success' => false,
                'errors' => $this->formatValidationErrors($errors),
            ], 400);
        }
        
        $settings->setUpdatedAt(new \DateTimeImmutable());
        $this->entityManager->flush();
        
        return $this->json([
            'success' => true,
            'data' => $this->serializeSettings($settings),
            'message' => 'Paramètres utilisateur mis à jour avec succès',
        ]);
    }
    
    #[Route('/notifications', name: 'api_user_notification_settings', methods: ['GET'])]
    public function getNotificationSettings(): JsonResponse
    {
        $user = $this->security->getUser();
        $settings = $user->getSettings() ?? new UserSettings();
        
        return $this->json([
            'success' => true,
            'data' => [
                'email_notifications' => $settings->getEmailPreferences()['notifications'] ?? true,
                'push_notifications' => $settings->getNotificationPreferences()['push'] ?? true,
                'in_app_notifications' => $settings->getNotificationPreferences()['in_app'] ?? true,
                'marketing_emails' => $settings->getEmailPreferences()['marketing'] ?? false,
                'newsletter' => $settings->getEmailPreferences()['newsletter'] ?? false,
            ],
        ]);
    }
    
    #[Route('/notifications', name: 'api_user_notification_settings_update', methods: ['PUT'])]
    public function updateNotificationSettings(Request $request): JsonResponse
    {
        $user = $this->security->getUser();
        $settings = $user->getSettings() ?? new UserSettings();
        
        if (!$user->getSettings()) {
            $settings->setUser($user);
            $this->entityManager->persist($settings);
        }
        
        $data = json_decode($request->getContent(), true);
        
        // Mise à jour des préférences de notification
        $notificationPrefs = $settings->getNotificationPreferences() ?? [];
        $emailPrefs = $settings->getEmailPreferences() ?? [];
        
        if (array_key_exists('push_notifications', $data)) {
            $notificationPrefs['push'] = (bool) $data['push_notifications'];
        }
        
        if (array_key_exists('in_app_notifications', $data)) {
            $notificationPrefs['in_app'] = (bool) $data['in_app_notifications'];
        }
        
        if (array_key_exists('email_notifications', $data)) {
            $emailPrefs['notifications'] = (bool) $data['email_notifications'];
        }
        
        if (array_key_exists('marketing_emails', $data)) {
            $emailPrefs['marketing'] = (bool) $data['marketing_emails'];
        }
        
        if (array_key_exists('newsletter', $data)) {
            $emailPrefs['newsletter'] = (bool) $data['newsletter'];
        }
        
        $settings->setNotificationPreferences($notificationPrefs);
        $settings->setEmailPreferences($emailPrefs);
        $settings->setUpdatedAt(new \DateTimeImmutable());
        
        $this->entityManager->flush();
        
        return $this->json([
            'success' => true,
            'data' => [
                'email_notifications' => $settings->getEmailPreferences()['notifications'] ?? true,
                'push_notifications' => $settings->getNotificationPreferences()['push'] ?? true,
                'in_app_notifications' => $settings->getNotificationPreferences()['in_app'] ?? true,
                'marketing_emails' => $settings->getEmailPreferences()['marketing'] ?? false,
                'newsletter' => $settings->getEmailPreferences()['newsletter'] ?? false,
            ],
            'message' => 'Préférences de notification mises à jour avec succès',
        ]);
    }
    
    #[Route('/privacy', name: 'api_user_privacy_settings', methods: ['GET'])]
    public function getPrivacySettings(): JsonResponse
    {
        $user = $this->security->getUser();
        $settings = $user->getSettings() ?? new UserSettings();
        
        return $this->json([
            'success' => true,
            'data' => [
                'show_email' => $settings->getPrivacyPreferences()['show_email'] ?? false,
                'show_phone' => $settings->getPrivacyPreferences()['show_phone'] ?? false,
                'show_location' => $settings->getPrivacyPreferences()['show_location'] ?? false,
                'show_activity' => $settings->getPrivacyPreferences()['show_activity'] ?? true,
                'search_engine_index' => $settings->getPrivacyPreferences()['search_engine_index'] ?? true,
                'data_sharing' => $settings->getPrivacyPreferences()['data_sharing'] ?? [],
            ],
        ]);
    }
    
    #[Route('/export-data', name: 'api_user_export_data', methods: ['GET'])]
    public function exportUserData(): JsonResponse
    {
        $user = $this->security->getUser();
        
        // Ici, vous devriez implémenter la logique pour exporter toutes les données de l'utilisateur
        // Ceci est un exemple simplifié
        $userData = [
            'profile' => [
                'id' => $user->getId(),
                'email' => $user->getEmail(),
                'first_name' => $user->getFirstName(),
                'last_name' => $user->getLastName(),
                'created_at' => $user->getCreatedAt() ? $user->getCreatedAt()->format('Y-m-d\TH:i:sP') : null,
            ],
            'settings' => $user->getSettings() ? $this->serializeSettings($user->getSettings()) : null,
            // Ajoutez d'autres données utilisateur ici (commandes, adresses, etc.)
        ];
        
        // Dans une implémentation réelle, vous pourriez générer un fichier JSON ou CSV
        // et l'envoyer par email ou le télécharger directement
        
        return $this->json([
            'success' => true,
            'data' => $userData,
            'message' => 'Données utilisateur exportées avec succès',
        ]);
    }
    
    #[Route('/delete-account', name: 'api_user_delete_account', methods: ['POST'])]
    public function deleteAccount(Request $request): JsonResponse
    {
        $user = $this->security->getUser();
        $data = json_decode($request->getContent(), true);
        
        // Vérifier le mot de passe
        $password = $data['password'] ?? '';
        $passwordValid = $this->isPasswordValid($user, $password);
        
        if (!$passwordValid) {
            return $this->json([
                'success' => false,
                'message' => 'Mot de passe incorrect',
            ], 400);
        }
        
        // Ici, vous devriez implémenter la logique de suppression du compte
        // Par exemple, désactiver le compte et planifier une suppression différée
        // pour se conformer aux réglementations sur la protection des données
        
        // Exemple de désactivation du compte
        $user->setIsActive(false);
        $user->setEmail('deleted_' . $user->getId() . '@deleted.user');
        $user->setDeletedAt(new \DateTimeImmutable());
        
        // Supprimer les données sensibles
        $user->setPassword('');
        $user->setResetToken(null);
        $user->setConfirmationToken(null);
        
        $this->entityManager->flush();
        
        // Déconnecter l'utilisateur
        $this->container->get('security.token_storage')->setToken(null);
        
        return $this->json([
            'success' => true,
            'message' => 'Votre compte a été supprimé avec succès. Nous sommes désolés de vous voir partir.',
        ]);
    }
    
    private function isPasswordValid(User $user, string $password): bool
    {
        // Implémentez la validation du mot de passe ici
        // Par exemple, en utilisant le UserPasswordEncoderInterface
        // Ceci est un exemple simplifié
        return password_verify($password, $user->getPassword());
    }
    
    private function serializeSettings(UserSettings $settings): array
    {
        return [
            'language' => $settings->getLanguage() ?? 'fr', // Français par défaut
            'timezone' => $settings->getTimezone() ?? 'Europe/Paris', // Fuseau horaire par défaut
            'date_format' => $settings->getDateFormat() ?? 'd/m/Y', // Format de date par défaut
            'time_format' => $settings->getTimeFormat() ?? 'H:i', // Format d'heure par défaut
            'currency' => $settings->getCurrency() ?? 'EUR', // Devise par défaut
            'notification_preferences' => $settings->getNotificationPreferences() ?? [
                'push' => true,
                'in_app' => true,
                'sound' => true,
                'vibrate' => true,
            ],
            'email_preferences' => $settings->getEmailPreferences() ?? [
                'notifications' => true,
                'marketing' => false,
                'newsletter' => false,
                'product_updates' => true,
            ],
            'privacy_preferences' => $settings->getPrivacyPreferences() ?? [
                'show_email' => false,
                'show_phone' => false,
                'show_location' => false,
                'show_activity' => true,
                'search_engine_index' => true,
                'data_sharing' => ['essential'],
            ],
            'accessibility_preferences' => $settings->getAccessibilityPreferences() ?? [
                'high_contrast' => false,
                'larger_text' => false,
                'reduce_motion' => false,
                'screen_reader' => false,
            ],
            'metadata' => $settings->getMetadata() ?? [],
            'created_at' => $settings->getCreatedAt() ? $settings->getCreatedAt()->format('Y-m-d\TH:i:sP') : null,
            'updated_at' => $settings->getUpdatedAt() ? $settings->getUpdatedAt()->format('Y-m-d\TH:i:sP') : null,
        ];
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
