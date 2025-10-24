<?php

namespace App\Repository;

use App\Entity\User;
use App\Entity\UserSettings;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<UserSettings>
 */
class UserSettingsRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, UserSettings::class);
    }

    public function save(UserSettings $entity, bool $flush = false): void
    {
        $this->getEntityManager()->persist($entity);

        if ($flush) {
            $this->getEntityManager()->flush();
        }
    }

    public function remove(UserSettings $entity, bool $flush = false): void
    {
        $this->getEntityManager()->remove($entity);

        if ($flush) {
            $this->getEntityManager()->flush();
        }
    }

    public function findOrCreateUserSettings(User $user): UserSettings
    {
        $settings = $this->findOneBy(['user' => $user]);

        if (!$settings) {
            $settings = new UserSettings();
            $settings->setUser($user);
            $this->getEntityManager()->persist($settings);
            $this->getEntityManager()->flush();
        }

        return $settings;
    }

    public function updateUserSetting(User $user, string $key, $value): void
    {
        $settings = $this->findOrCreateUserSettings($user);
        $settings->set($key, $value);
        $this->save($settings, true);
    }

    public function getUserSetting(User $user, string $key, $default = null)
    {
        $settings = $this->findOneBy(['user' => $user]);
        
        if (!$settings) {
            return $default;
        }

        return $settings->get($key, $default);
    }

    public function getNotificationPreferences(User $user): array
    {
        $settings = $this->findOneBy(['user' => $user]);
        
        if (!$settings) {
            return [
                'email_notifications' => true,
                'push_notifications' => true,
                'marketing_emails' => false,
                'order_updates' => true,
                'promotions' => true,
                'newsletter' => false,
            ];
        }

        return [
            'email_notifications' => $settings->get('email_notifications', true),
            'push_notifications' => $settings->get('push_notifications', true),
            'marketing_emails' => $settings->get('marketing_emails', false),
            'order_updates' => $settings->get('order_updates', true),
            'promotions' => $settings->get('promotions', true),
            'newsletter' => $settings->get('newsletter', false),
        ];
    }

    public function updateNotificationPreferences(User $user, array $preferences): void
    {
        $settings = $this->findOrCreateUserSettings($user);
        
        foreach ($preferences as $key => $value) {
            $settings->set($key, $value);
        }
        
        $this->save($settings, true);
    }

    public function getUsersWithNotificationEnabled(string $notificationType, bool $value = true): array
    {
        $conn = $this->getEntityManager()->getConnection();
        $sql = 'SELECT user_id FROM user_settings WHERE JSON_EXTRACT(settings, :path) = :value';
        
        $stmt = $conn->prepare($sql);
        $result = $stmt->executeQuery([
            'path' => sprintf('$.%s', $notificationType),
            'value' => $value ? 'true' : 'false'
        ]);
        
        $userIds = [];
        foreach ($result->fetchAllAssociative() as $row) {
            $userIds[] = $row['user_id'];
        }
        
        return $userIds;
    }

    public function getUsersWithSetting(string $key, $value): array
    {
        return $this->createQueryBuilder('us')
            ->select('IDENTITY(us.user) as id')
            ->where('JSON_EXTRACT(us.settings, :path) = :value')
            ->setParameter('path', sprintf('$.%s', $key))
            ->setParameter('value', json_encode($value))
            ->getQuery()
            ->getSingleColumnResult();
    }

    public function getUsersWithNewsletterSubscription(): array
    {
        return $this->getUsersWithSetting('newsletter', true);
    }

    public function getUsersWithMarketingEmails(): array
    {
        return $this->getUsersWithSetting('marketing_emails', true);
    }

    public function getUsersWithPushNotifications(): array
    {
        return $this->getUsersWithSetting('push_notifications', true);
    }
}
