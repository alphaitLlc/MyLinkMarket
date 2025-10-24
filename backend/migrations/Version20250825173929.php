<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/**
 * Auto-generated Migration: Please modify to your needs!
 */
final class Version20250825173929 extends AbstractMigration
{
    public function getDescription(): string
    {
        return '';
    }

    public function up(Schema $schema): void
    {
        // this up() migration is auto-generated, please modify it to your needs
        $this->addSql('CREATE TABLE address (id INT AUTO_INCREMENT NOT NULL, user_id INT NOT NULL, full_name VARCHAR(255) NOT NULL, street VARCHAR(255) NOT NULL, city VARCHAR(100) NOT NULL, postal_code VARCHAR(20) NOT NULL, country VARCHAR(100) NOT NULL, phone VARCHAR(20) NOT NULL, type VARCHAR(20) NOT NULL, is_default TINYINT(1) NOT NULL, created_at DATETIME NOT NULL COMMENT \'(DC2Type:datetime_immutable)\', updated_at DATETIME NOT NULL COMMENT \'(DC2Type:datetime_immutable)\', INDEX IDX_D4E6F81A76ED395 (user_id), PRIMARY KEY(id)) DEFAULT CHARACTER SET utf8mb4 COLLATE `utf8mb4_unicode_ci` ENGINE = InnoDB');
        $this->addSql('CREATE TABLE analytics (id INT AUTO_INCREMENT NOT NULL, user_id INT NOT NULL, event_type VARCHAR(50) NOT NULL, event_name VARCHAR(255) NOT NULL, properties JSON NOT NULL, value NUMERIC(12, 2) DEFAULT NULL, currency VARCHAR(3) DEFAULT NULL, source VARCHAR(255) DEFAULT NULL, medium VARCHAR(255) DEFAULT NULL, campaign VARCHAR(255) DEFAULT NULL, session_id VARCHAR(255) DEFAULT NULL, ip_address VARCHAR(45) DEFAULT NULL, user_agent VARCHAR(500) DEFAULT NULL, referrer VARCHAR(255) DEFAULT NULL, country VARCHAR(2) DEFAULT NULL, city VARCHAR(100) DEFAULT NULL, device VARCHAR(100) DEFAULT NULL, browser VARCHAR(100) DEFAULT NULL, os VARCHAR(100) DEFAULT NULL, created_at DATETIME NOT NULL, event_date DATE NOT NULL, event_hour INT DEFAULT NULL, INDEX IDX_EAC2E688A76ED395 (user_id), PRIMARY KEY(id)) DEFAULT CHARACTER SET utf8mb4 COLLATE `utf8mb4_unicode_ci` ENGINE = InnoDB');
        $this->addSql('CREATE TABLE cart (id INT AUTO_INCREMENT NOT NULL, user_id INT NOT NULL, created_at DATETIME NOT NULL COMMENT \'(DC2Type:datetime_immutable)\', updated_at DATETIME NOT NULL COMMENT \'(DC2Type:datetime_immutable)\', session_id VARCHAR(20) DEFAULT NULL, status VARCHAR(50) NOT NULL, UNIQUE INDEX UNIQ_BA388B7A76ED395 (user_id), PRIMARY KEY(id)) DEFAULT CHARACTER SET utf8mb4 COLLATE `utf8mb4_unicode_ci` ENGINE = InnoDB');
        $this->addSql('CREATE TABLE cart_item (id INT AUTO_INCREMENT NOT NULL, cart_id INT NOT NULL, product_id INT NOT NULL, quantity INT NOT NULL, price NUMERIC(12, 2) NOT NULL, original_price NUMERIC(12, 2) DEFAULT NULL, variant_data JSON DEFAULT NULL, created_at DATETIME NOT NULL COMMENT \'(DC2Type:datetime_immutable)\', updated_at DATETIME NOT NULL COMMENT \'(DC2Type:datetime_immutable)\', INDEX IDX_F0FE25271AD5CDBF (cart_id), INDEX IDX_F0FE25274584665A (product_id), PRIMARY KEY(id)) DEFAULT CHARACTER SET utf8mb4 COLLATE `utf8mb4_unicode_ci` ENGINE = InnoDB');
        $this->addSql('CREATE TABLE category (id INT AUTO_INCREMENT NOT NULL, parent_id INT DEFAULT NULL, name VARCHAR(255) NOT NULL, slug VARCHAR(255) NOT NULL, description LONGTEXT DEFAULT NULL, image VARCHAR(255) DEFAULT NULL, is_active TINYINT(1) NOT NULL, show_in_menu TINYINT(1) NOT NULL, show_in_homepage TINYINT(1) NOT NULL, position INT DEFAULT 0 NOT NULL, created_at DATETIME NOT NULL COMMENT \'(DC2Type:datetime_immutable)\', updated_at DATETIME NOT NULL COMMENT \'(DC2Type:datetime_immutable)\', UNIQUE INDEX UNIQ_64C19C1989D9B62 (slug), INDEX IDX_64C19C1727ACA70 (parent_id), PRIMARY KEY(id)) DEFAULT CHARACTER SET utf8mb4 COLLATE `utf8mb4_unicode_ci` ENGINE = InnoDB');
        $this->addSql('CREATE TABLE coupon (id INT AUTO_INCREMENT NOT NULL, code VARCHAR(50) NOT NULL, type VARCHAR(20) NOT NULL, value NUMERIC(10, 2) NOT NULL, min_purchase NUMERIC(10, 2) DEFAULT NULL, max_uses INT DEFAULT NULL, used_count INT NOT NULL, starts_at DATETIME NOT NULL COMMENT \'(DC2Type:datetime_immutable)\', expires_at DATETIME NOT NULL COMMENT \'(DC2Type:datetime_immutable)\', is_active TINYINT(1) NOT NULL, created_at DATETIME NOT NULL COMMENT \'(DC2Type:datetime_immutable)\', updated_at DATETIME NOT NULL COMMENT \'(DC2Type:datetime_immutable)\', UNIQUE INDEX UNIQ_64BF3F0277153098 (code), PRIMARY KEY(id)) DEFAULT CHARACTER SET utf8mb4 COLLATE `utf8mb4_unicode_ci` ENGINE = InnoDB');
        $this->addSql('CREATE TABLE coupon_product (coupon_id INT NOT NULL, product_id INT NOT NULL, INDEX IDX_3C22473B66C5951B (coupon_id), INDEX IDX_3C22473B4584665A (product_id), PRIMARY KEY(coupon_id, product_id)) DEFAULT CHARACTER SET utf8mb4 COLLATE `utf8mb4_unicode_ci` ENGINE = InnoDB');
        $this->addSql('CREATE TABLE coupon_category (coupon_id INT NOT NULL, category_id INT NOT NULL, INDEX IDX_1FCF47F366C5951B (coupon_id), INDEX IDX_1FCF47F312469DE2 (category_id), PRIMARY KEY(coupon_id, category_id)) DEFAULT CHARACTER SET utf8mb4 COLLATE `utf8mb4_unicode_ci` ENGINE = InnoDB');
        $this->addSql('CREATE TABLE funnel (id INT AUTO_INCREMENT NOT NULL, name VARCHAR(255) NOT NULL, slug VARCHAR(255) NOT NULL, status VARCHAR(20) NOT NULL, is_public TINYINT(1) NOT NULL, views INT NOT NULL, conversions INT NOT NULL, revenue DOUBLE PRECISION NOT NULL, created_at DATETIME NOT NULL COMMENT \'(DC2Type:datetime_immutable)\', updated_at DATETIME NOT NULL COMMENT \'(DC2Type:datetime_immutable)\', UNIQUE INDEX UNIQ_9B63F6D0989D9B62 (slug), PRIMARY KEY(id)) DEFAULT CHARACTER SET utf8mb4 COLLATE `utf8mb4_unicode_ci` ENGINE = InnoDB');
        $this->addSql('CREATE TABLE funnel_page (id INT AUTO_INCREMENT NOT NULL, funnel_id INT NOT NULL, title VARCHAR(255) NOT NULL, slug VARCHAR(255) NOT NULL, content JSON NOT NULL, seo JSON NOT NULL, `order` INT NOT NULL, is_active TINYINT(1) NOT NULL, created_at DATETIME NOT NULL COMMENT \'(DC2Type:datetime_immutable)\', updated_at DATETIME NOT NULL COMMENT \'(DC2Type:datetime_immutable)\', INDEX IDX_BBF3D6B17D958642 (funnel_id), PRIMARY KEY(id)) DEFAULT CHARACTER SET utf8mb4 COLLATE `utf8mb4_unicode_ci` ENGINE = InnoDB');
        $this->addSql('CREATE TABLE inventory (id INT AUTO_INCREMENT NOT NULL, product_id INT NOT NULL, variant_id INT DEFAULT NULL, quantity INT NOT NULL, location VARCHAR(100) NOT NULL, low_stock_threshold INT NOT NULL, updated_at DATETIME NOT NULL COMMENT \'(DC2Type:datetime_immutable)\', INDEX IDX_B12D4A364584665A (product_id), INDEX IDX_B12D4A363B69A9AF (variant_id), PRIMARY KEY(id)) DEFAULT CHARACTER SET utf8mb4 COLLATE `utf8mb4_unicode_ci` ENGINE = InnoDB');
        $this->addSql('CREATE TABLE kycdocument (id INT AUTO_INCREMENT NOT NULL, user_id INT NOT NULL, type VARCHAR(50) NOT NULL, file_path VARCHAR(255) NOT NULL, file_hash VARCHAR(255) DEFAULT NULL, status VARCHAR(20) NOT NULL, rejection_reason LONGTEXT DEFAULT NULL, uploaded_at DATETIME NOT NULL, verified_at DATETIME DEFAULT NULL, metadata JSON DEFAULT NULL, verified_by VARCHAR(255) DEFAULT NULL, expires_at DATETIME DEFAULT NULL, original_filename VARCHAR(255) DEFAULT NULL, file_size INT DEFAULT NULL, mime_type VARCHAR(100) DEFAULT NULL, INDEX IDX_CA8BE6BCA76ED395 (user_id), PRIMARY KEY(id)) DEFAULT CHARACTER SET utf8mb4 COLLATE `utf8mb4_unicode_ci` ENGINE = InnoDB');
        $this->addSql('CREATE TABLE live_stream (id INT AUTO_INCREMENT NOT NULL, streamer_id INT NOT NULL, title VARCHAR(255) NOT NULL, description LONGTEXT DEFAULT NULL, status VARCHAR(20) NOT NULL, scheduled_at DATETIME DEFAULT NULL, started_at DATETIME DEFAULT NULL, ended_at DATETIME DEFAULT NULL, stream_key VARCHAR(255) DEFAULT NULL, stream_url VARCHAR(255) DEFAULT NULL, playback_url VARCHAR(255) DEFAULT NULL, thumbnail VARCHAR(255) DEFAULT NULL, viewer_count INT DEFAULT NULL, max_viewers INT DEFAULT NULL, total_views INT DEFAULT NULL, revenue NUMERIC(10, 2) DEFAULT NULL, orders_count INT DEFAULT NULL, settings JSON DEFAULT NULL, tags JSON NOT NULL, is_public TINYINT(1) NOT NULL, allow_chat TINYINT(1) NOT NULL, record_stream TINYINT(1) NOT NULL, recording_url VARCHAR(255) DEFAULT NULL, created_at DATETIME NOT NULL, updated_at DATETIME NOT NULL, INDEX IDX_93BF08C825F432AD (streamer_id), PRIMARY KEY(id)) DEFAULT CHARACTER SET utf8mb4 COLLATE `utf8mb4_unicode_ci` ENGINE = InnoDB');
        $this->addSql('CREATE TABLE live_stream_product (live_stream_id INT NOT NULL, product_id INT NOT NULL, INDEX IDX_40940B556AFA264E (live_stream_id), INDEX IDX_40940B554584665A (product_id), PRIMARY KEY(live_stream_id, product_id)) DEFAULT CHARACTER SET utf8mb4 COLLATE `utf8mb4_unicode_ci` ENGINE = InnoDB');
        $this->addSql('CREATE TABLE live_stream_message (id INT AUTO_INCREMENT NOT NULL, live_stream_id INT NOT NULL, user_id INT NOT NULL, parent_message_id INT DEFAULT NULL, content LONGTEXT NOT NULL, type VARCHAR(20) NOT NULL, metadata JSON DEFAULT NULL, created_at DATETIME NOT NULL, is_visible TINYINT(1) NOT NULL, is_pinned TINYINT(1) DEFAULT NULL, updated_at DATETIME DEFAULT NULL, like_count INT DEFAULT NULL, reply_count INT DEFAULT NULL, moderation_status VARCHAR(50) DEFAULT NULL, moderation_reason LONGTEXT DEFAULT NULL, INDEX IDX_25633F876AFA264E (live_stream_id), INDEX IDX_25633F87A76ED395 (user_id), INDEX IDX_25633F8714399779 (parent_message_id), PRIMARY KEY(id)) DEFAULT CHARACTER SET utf8mb4 COLLATE `utf8mb4_unicode_ci` ENGINE = InnoDB');
        $this->addSql('CREATE TABLE live_stream_viewer (id INT AUTO_INCREMENT NOT NULL, live_stream_id INT NOT NULL, user_id INT DEFAULT NULL, session_id VARCHAR(255) DEFAULT NULL, ip_address VARCHAR(100) DEFAULT NULL, user_agent VARCHAR(255) DEFAULT NULL, joined_at DATETIME NOT NULL, left_at DATETIME DEFAULT NULL, watch_duration INT DEFAULT NULL, is_active TINYINT(1) NOT NULL, message_count INT DEFAULT NULL, like_count INT DEFAULT NULL, metadata JSON DEFAULT NULL, viewer_type VARCHAR(50) DEFAULT NULL, INDEX IDX_D4ACC9D86AFA264E (live_stream_id), INDEX IDX_D4ACC9D8A76ED395 (user_id), PRIMARY KEY(id)) DEFAULT CHARACTER SET utf8mb4 COLLATE `utf8mb4_unicode_ci` ENGINE = InnoDB');
        $this->addSql('CREATE TABLE messages (id INT AUTO_INCREMENT NOT NULL, sender_id INT NOT NULL, receiver_id INT NOT NULL, parent_message_id INT DEFAULT NULL, content LONGTEXT NOT NULL, timestamp DATETIME NOT NULL, is_read TINYINT(1) DEFAULT 0 NOT NULL, read_at DATETIME DEFAULT NULL, message_type VARCHAR(50) DEFAULT NULL, attachments JSON DEFAULT NULL, subject VARCHAR(255) DEFAULT NULL, is_deleted_for_sender TINYINT(1) DEFAULT 0 NOT NULL, is_deleted_for_receiver TINYINT(1) DEFAULT 0 NOT NULL, is_edited TINYINT(1) DEFAULT 0 NOT NULL, edited_at DATETIME DEFAULT NULL, edit_history JSON DEFAULT NULL, INDEX IDX_DB021E96F624B39D (sender_id), INDEX IDX_DB021E96CD53EDB6 (receiver_id), INDEX IDX_DB021E9614399779 (parent_message_id), PRIMARY KEY(id)) DEFAULT CHARACTER SET utf8mb4 COLLATE `utf8mb4_unicode_ci` ENGINE = InnoDB');
        $this->addSql('CREATE TABLE notification (id INT AUTO_INCREMENT NOT NULL, user_id INT NOT NULL, title VARCHAR(255) NOT NULL, message LONGTEXT NOT NULL, type VARCHAR(20) NOT NULL, is_read TINYINT(1) NOT NULL, action JSON DEFAULT NULL, created_at DATETIME NOT NULL COMMENT \'(DC2Type:datetime_immutable)\', read_at DATETIME DEFAULT NULL COMMENT \'(DC2Type:datetime_immutable)\', priority VARCHAR(50) DEFAULT NULL, category VARCHAR(100) DEFAULT NULL, data JSON DEFAULT NULL, expires_at DATETIME DEFAULT NULL COMMENT \'(DC2Type:datetime_immutable)\', is_archived TINYINT(1) NOT NULL, INDEX IDX_BF5476CAA76ED395 (user_id), PRIMARY KEY(id)) DEFAULT CHARACTER SET utf8mb4 COLLATE `utf8mb4_unicode_ci` ENGINE = InnoDB');
        $this->addSql('CREATE TABLE `order` (id INT AUTO_INCREMENT NOT NULL, user_id INT NOT NULL, shipping_address_id INT DEFAULT NULL, billing_address_id INT DEFAULT NULL, order_number VARCHAR(20) NOT NULL, status VARCHAR(50) NOT NULL, total NUMERIC(10, 2) NOT NULL, subtotal NUMERIC(10, 2) NOT NULL, shipping_cost NUMERIC(10, 2) DEFAULT NULL, tax_amount NUMERIC(10, 2) DEFAULT NULL, discount_amount NUMERIC(10, 2) DEFAULT NULL, created_at DATETIME NOT NULL COMMENT \'(DC2Type:datetime_immutable)\', updated_at DATETIME DEFAULT NULL COMMENT \'(DC2Type:datetime_immutable)\', completed_at DATETIME DEFAULT NULL COMMENT \'(DC2Type:datetime_immutable)\', cancelled_at DATETIME DEFAULT NULL COMMENT \'(DC2Type:datetime_immutable)\', notes LONGTEXT DEFAULT NULL, metadata JSON DEFAULT NULL, UNIQUE INDEX UNIQ_F5299398551F0F81 (order_number), INDEX IDX_F5299398A76ED395 (user_id), UNIQUE INDEX UNIQ_F52993984D4CFF2B (shipping_address_id), UNIQUE INDEX UNIQ_F529939879D0C0E4 (billing_address_id), PRIMARY KEY(id)) DEFAULT CHARACTER SET utf8mb4 COLLATE `utf8mb4_unicode_ci` ENGINE = InnoDB');
        $this->addSql('CREATE TABLE order_item (id INT AUTO_INCREMENT NOT NULL, order_id INT NOT NULL, product_id INT NOT NULL, variant_id INT DEFAULT NULL, quantity INT NOT NULL, price NUMERIC(10, 2) NOT NULL, original_price NUMERIC(10, 2) DEFAULT NULL, total NUMERIC(10, 2) NOT NULL, variant_data JSON DEFAULT NULL, weight NUMERIC(10, 2) DEFAULT NULL, sku VARCHAR(50) DEFAULT NULL, created_at DATETIME NOT NULL COMMENT \'(DC2Type:datetime_immutable)\', updated_at DATETIME DEFAULT NULL COMMENT \'(DC2Type:datetime_immutable)\', INDEX IDX_52EA1F098D9F6D38 (order_id), INDEX IDX_52EA1F094584665A (product_id), INDEX IDX_52EA1F093B69A9AF (variant_id), PRIMARY KEY(id)) DEFAULT CHARACTER SET utf8mb4 COLLATE `utf8mb4_unicode_ci` ENGINE = InnoDB');
        $this->addSql('CREATE TABLE payment (id INT AUTO_INCREMENT NOT NULL, order_id INT NOT NULL, amount NUMERIC(10, 2) NOT NULL, currency VARCHAR(3) NOT NULL, method VARCHAR(20) NOT NULL, status VARCHAR(20) NOT NULL, transaction_id VARCHAR(100) DEFAULT NULL, details JSON DEFAULT NULL, paid_at DATETIME DEFAULT NULL COMMENT \'(DC2Type:datetime_immutable)\', created_at DATETIME NOT NULL COMMENT \'(DC2Type:datetime_immutable)\', updated_at DATETIME NOT NULL COMMENT \'(DC2Type:datetime_immutable)\', INDEX IDX_6D28840D8D9F6D38 (order_id), PRIMARY KEY(id)) DEFAULT CHARACTER SET utf8mb4 COLLATE `utf8mb4_unicode_ci` ENGINE = InnoDB');
        $this->addSql('CREATE TABLE product_variant (id INT AUTO_INCREMENT NOT NULL, product_id INT NOT NULL, sku VARCHAR(100) NOT NULL, barcode VARCHAR(100) DEFAULT NULL, price NUMERIC(10, 2) NOT NULL, original_price NUMERIC(10, 2) DEFAULT NULL, stock INT NOT NULL, low_stock_threshold INT DEFAULT 5 NOT NULL, is_active TINYINT(1) DEFAULT 1 NOT NULL, attributes JSON NOT NULL, size VARCHAR(50) DEFAULT NULL, color VARCHAR(50) DEFAULT NULL, material VARCHAR(50) DEFAULT NULL, weight DOUBLE PRECISION DEFAULT NULL, length DOUBLE PRECISION DEFAULT NULL, width DOUBLE PRECISION DEFAULT NULL, height DOUBLE PRECISION DEFAULT NULL, created_at DATETIME NOT NULL COMMENT \'(DC2Type:datetime_immutable)\', updated_at DATETIME NOT NULL COMMENT \'(DC2Type:datetime_immutable)\', UNIQUE INDEX UNIQ_209AA41DF9038C4 (sku), INDEX IDX_209AA41D4584665A (product_id), PRIMARY KEY(id)) DEFAULT CHARACTER SET utf8mb4 COLLATE `utf8mb4_unicode_ci` ENGINE = InnoDB');
        $this->addSql('CREATE TABLE products (id INT AUTO_INCREMENT NOT NULL, supplier_id INT NOT NULL, name VARCHAR(255) NOT NULL, sku VARCHAR(50) NOT NULL, price NUMERIC(10, 2) NOT NULL, original_price NUMERIC(10, 2) DEFAULT NULL, image_url VARCHAR(255) DEFAULT NULL, images JSON DEFAULT NULL, category VARCHAR(50) NOT NULL, shipping_type VARCHAR(20) NOT NULL, location VARCHAR(100) NOT NULL, brand VARCHAR(100) DEFAULT NULL, model VARCHAR(100) DEFAULT NULL, gtin VARCHAR(50) DEFAULT NULL, description LONGTEXT DEFAULT NULL, short_description LONGTEXT DEFAULT NULL, min_order_quantity INT DEFAULT 1 NOT NULL, stock INT NOT NULL, is_new TINYINT(1) DEFAULT 0 NOT NULL, created_at DATETIME NOT NULL, rating NUMERIC(3, 2) DEFAULT NULL, review_count INT DEFAULT 0 NOT NULL, view_count INT DEFAULT 0 NOT NULL, specifications JSON DEFAULT NULL, status VARCHAR(20) DEFAULT \'draft\' NOT NULL, updated_at DATETIME DEFAULT NULL, UNIQUE INDEX UNIQ_B3BA5A5A5E237E06 (name), UNIQUE INDEX UNIQ_B3BA5A5AF9038C4 (sku), INDEX IDX_B3BA5A5A2ADD6D8C (supplier_id), PRIMARY KEY(id)) DEFAULT CHARACTER SET utf8mb4 COLLATE `utf8mb4_unicode_ci` ENGINE = InnoDB');
        $this->addSql('CREATE TABLE product_categories (product_id INT NOT NULL, category_id INT NOT NULL, INDEX IDX_A99419434584665A (product_id), INDEX IDX_A994194312469DE2 (category_id), PRIMARY KEY(product_id, category_id)) DEFAULT CHARACTER SET utf8mb4 COLLATE `utf8mb4_unicode_ci` ENGINE = InnoDB');
        $this->addSql('CREATE TABLE promotion (id INT AUTO_INCREMENT NOT NULL, code VARCHAR(50) NOT NULL, type VARCHAR(20) NOT NULL, value NUMERIC(10, 2) NOT NULL, min_purchase NUMERIC(10, 2) DEFAULT NULL, max_uses INT DEFAULT NULL, used_count INT NOT NULL, starts_at DATETIME NOT NULL COMMENT \'(DC2Type:datetime_immutable)\', ends_at DATETIME NOT NULL COMMENT \'(DC2Type:datetime_immutable)\', is_active TINYINT(1) NOT NULL, created_at DATETIME NOT NULL COMMENT \'(DC2Type:datetime_immutable)\', updated_at DATETIME NOT NULL COMMENT \'(DC2Type:datetime_immutable)\', UNIQUE INDEX UNIQ_C11D7DD177153098 (code), PRIMARY KEY(id)) DEFAULT CHARACTER SET utf8mb4 COLLATE `utf8mb4_unicode_ci` ENGINE = InnoDB');
        $this->addSql('CREATE TABLE promotion_product (promotion_id INT NOT NULL, product_id INT NOT NULL, INDEX IDX_8B37F297139DF194 (promotion_id), INDEX IDX_8B37F2974584665A (product_id), PRIMARY KEY(promotion_id, product_id)) DEFAULT CHARACTER SET utf8mb4 COLLATE `utf8mb4_unicode_ci` ENGINE = InnoDB');
        $this->addSql('CREATE TABLE promotion_category (promotion_id INT NOT NULL, category_id INT NOT NULL, INDEX IDX_C018BD85139DF194 (promotion_id), INDEX IDX_C018BD8512469DE2 (category_id), PRIMARY KEY(promotion_id, category_id)) DEFAULT CHARACTER SET utf8mb4 COLLATE `utf8mb4_unicode_ci` ENGINE = InnoDB');
        $this->addSql('CREATE TABLE recurring_payment (id INT AUTO_INCREMENT NOT NULL, user_id INT NOT NULL, subscription_id INT NOT NULL, amount NUMERIC(10, 2) NOT NULL, currency VARCHAR(3) NOT NULL, `interval` VARCHAR(20) NOT NULL, next_payment_date DATETIME NOT NULL COMMENT \'(DC2Type:datetime_immutable)\', payment_method VARCHAR(50) NOT NULL, status VARCHAR(20) NOT NULL, total_payments INT DEFAULT 0 NOT NULL, total_amount_paid NUMERIC(10, 2) DEFAULT \'0\' NOT NULL, payment_history JSON DEFAULT NULL, created_at DATETIME NOT NULL COMMENT \'(DC2Type:datetime_immutable)\', updated_at DATETIME NOT NULL COMMENT \'(DC2Type:datetime_immutable)\', cancelled_at DATETIME DEFAULT NULL COMMENT \'(DC2Type:datetime_immutable)\', INDEX IDX_B5DE1184A76ED395 (user_id), INDEX IDX_B5DE11849A1887DC (subscription_id), PRIMARY KEY(id)) DEFAULT CHARACTER SET utf8mb4 COLLATE `utf8mb4_unicode_ci` ENGINE = InnoDB');
        $this->addSql('CREATE TABLE review (id INT AUTO_INCREMENT NOT NULL, user_id INT NOT NULL, product_id INT NOT NULL, rating SMALLINT NOT NULL, comment LONGTEXT NOT NULL, images JSON DEFAULT NULL, likes INT DEFAULT 0 NOT NULL, dislikes INT DEFAULT 0 NOT NULL, is_verified_purchase TINYINT(1) DEFAULT 0 NOT NULL, is_approved TINYINT(1) DEFAULT 0 NOT NULL, created_at DATETIME NOT NULL COMMENT \'(DC2Type:datetime_immutable)\', updated_at DATETIME NOT NULL COMMENT \'(DC2Type:datetime_immutable)\', INDEX IDX_794381C6A76ED395 (user_id), INDEX IDX_794381C64584665A (product_id), PRIMARY KEY(id)) DEFAULT CHARACTER SET utf8mb4 COLLATE `utf8mb4_unicode_ci` ENGINE = InnoDB');
        $this->addSql('CREATE TABLE review_helpful_vote (id INT AUTO_INCREMENT NOT NULL, review_id INT NOT NULL, user_id INT NOT NULL, is_helpful TINYINT(1) NOT NULL, voted_at DATETIME NOT NULL COMMENT \'(DC2Type:datetime_immutable)\', INDEX IDX_48A1C03E2E969B (review_id), INDEX IDX_48A1C0A76ED395 (user_id), PRIMARY KEY(id)) DEFAULT CHARACTER SET utf8mb4 COLLATE `utf8mb4_unicode_ci` ENGINE = InnoDB');
        $this->addSql('CREATE TABLE shipping_method (id INT AUTO_INCREMENT NOT NULL, name VARCHAR(100) NOT NULL, description LONGTEXT DEFAULT NULL, price NUMERIC(10, 2) NOT NULL, estimated_delivery VARCHAR(50) NOT NULL, is_active TINYINT(1) NOT NULL, is_default TINYINT(1) NOT NULL, countries JSON NOT NULL, position INT DEFAULT 0 NOT NULL, created_at DATETIME NOT NULL COMMENT \'(DC2Type:datetime_immutable)\', updated_at DATETIME NOT NULL COMMENT \'(DC2Type:datetime_immutable)\', PRIMARY KEY(id)) DEFAULT CHARACTER SET utf8mb4 COLLATE `utf8mb4_unicode_ci` ENGINE = InnoDB');
        $this->addSql('CREATE TABLE social_share (id INT AUTO_INCREMENT NOT NULL, user_id INT NOT NULL, platform VARCHAR(50) NOT NULL, entity_type VARCHAR(50) NOT NULL, entity_id VARCHAR(255) NOT NULL, url VARCHAR(255) DEFAULT NULL, utm_params JSON DEFAULT NULL, created_at DATETIME NOT NULL, ip_address VARCHAR(45) DEFAULT NULL, user_agent VARCHAR(255) DEFAULT NULL, country VARCHAR(10) DEFAULT NULL, click_count INT DEFAULT NULL, last_click_at DATETIME DEFAULT NULL, INDEX IDX_A59629C8A76ED395 (user_id), PRIMARY KEY(id)) DEFAULT CHARACTER SET utf8mb4 COLLATE `utf8mb4_unicode_ci` ENGINE = InnoDB');
        $this->addSql('CREATE TABLE subscription (id INT AUTO_INCREMENT NOT NULL, user_id INT NOT NULL, plan VARCHAR(50) NOT NULL, status VARCHAR(20) NOT NULL, price NUMERIC(10, 2) NOT NULL, currency VARCHAR(3) NOT NULL, billing_cycle VARCHAR(20) NOT NULL, starts_at DATETIME NOT NULL COMMENT \'(DC2Type:datetime_immutable)\', ends_at DATETIME DEFAULT NULL COMMENT \'(DC2Type:datetime_immutable)\', cancelled_at DATETIME DEFAULT NULL COMMENT \'(DC2Type:datetime_immutable)\', auto_renew TINYINT(1) NOT NULL, features JSON DEFAULT NULL, created_at DATETIME NOT NULL COMMENT \'(DC2Type:datetime_immutable)\', updated_at DATETIME NOT NULL COMMENT \'(DC2Type:datetime_immutable)\', trial_days INT DEFAULT NULL, trial_ends_at DATETIME DEFAULT NULL COMMENT \'(DC2Type:datetime_immutable)\', payment_method_id VARCHAR(100) DEFAULT NULL, stripe_subscription_id VARCHAR(255) DEFAULT NULL, paypal_subscription_id VARCHAR(255) DEFAULT NULL, INDEX IDX_A3C664D3A76ED395 (user_id), PRIMARY KEY(id)) DEFAULT CHARACTER SET utf8mb4 COLLATE `utf8mb4_unicode_ci` ENGINE = InnoDB');
        $this->addSql('CREATE TABLE support_message (id INT AUTO_INCREMENT NOT NULL, ticket_id INT NOT NULL, sender_id INT NOT NULL, message LONGTEXT NOT NULL, attachments JSON DEFAULT NULL, is_read TINYINT(1) NOT NULL, created_at DATETIME NOT NULL COMMENT \'(DC2Type:datetime_immutable)\', read_at DATETIME DEFAULT NULL COMMENT \'(DC2Type:datetime_immutable)\', is_internal_note TINYINT(1) NOT NULL, message_format VARCHAR(20) DEFAULT NULL, INDEX IDX_B883883700047D2 (ticket_id), INDEX IDX_B883883F624B39D (sender_id), PRIMARY KEY(id)) DEFAULT CHARACTER SET utf8mb4 COLLATE `utf8mb4_unicode_ci` ENGINE = InnoDB');
        $this->addSql('CREATE TABLE support_ticket (id INT AUTO_INCREMENT NOT NULL, user_id INT NOT NULL, assigned_to_id INT DEFAULT NULL, subject VARCHAR(100) NOT NULL, description LONGTEXT NOT NULL, status VARCHAR(20) NOT NULL, priority VARCHAR(10) NOT NULL, category VARCHAR(50) NOT NULL, created_at DATETIME NOT NULL COMMENT \'(DC2Type:datetime_immutable)\', updated_at DATETIME NOT NULL COMMENT \'(DC2Type:datetime_immutable)\', reference_number VARCHAR(50) DEFAULT NULL, INDEX IDX_1F5A4D53A76ED395 (user_id), INDEX IDX_1F5A4D53F4BD7827 (assigned_to_id), PRIMARY KEY(id)) DEFAULT CHARACTER SET utf8mb4 COLLATE `utf8mb4_unicode_ci` ENGINE = InnoDB');
        $this->addSql('CREATE TABLE `user` (id INT AUTO_INCREMENT NOT NULL, email VARCHAR(180) NOT NULL, roles JSON NOT NULL, password VARCHAR(255) NOT NULL, name VARCHAR(255) NOT NULL, first_name VARCHAR(100) DEFAULT NULL, last_name VARCHAR(100) DEFAULT NULL, avatar VARCHAR(255) DEFAULT NULL, company_name VARCHAR(255) DEFAULT NULL, phone VARCHAR(20) DEFAULT NULL, date_of_birth DATE DEFAULT NULL, is_verified TINYINT(1) NOT NULL, is_active TINYINT(1) NOT NULL, created_at DATETIME NOT NULL COMMENT \'(DC2Type:datetime_immutable)\', updated_at DATETIME NOT NULL COMMENT \'(DC2Type:datetime_immutable)\', last_login DATETIME DEFAULT NULL COMMENT \'(DC2Type:datetime_immutable)\', UNIQUE INDEX UNIQ_8D93D649E7927C74 (email), PRIMARY KEY(id)) DEFAULT CHARACTER SET utf8mb4 COLLATE `utf8mb4_unicode_ci` ENGINE = InnoDB');
        $this->addSql('CREATE TABLE user_settings (id INT AUTO_INCREMENT NOT NULL, user_id INT NOT NULL, notifications JSON NOT NULL, privacy JSON NOT NULL, language VARCHAR(10) NOT NULL, currency VARCHAR(3) NOT NULL, theme VARCHAR(10) NOT NULL, updated_at DATETIME NOT NULL COMMENT \'(DC2Type:datetime_immutable)\', preferences JSON DEFAULT NULL, communication JSON DEFAULT NULL, UNIQUE INDEX UNIQ_5C844C5A76ED395 (user_id), PRIMARY KEY(id)) DEFAULT CHARACTER SET utf8mb4 COLLATE `utf8mb4_unicode_ci` ENGINE = InnoDB');
        $this->addSql('CREATE TABLE wishlist (id INT AUTO_INCREMENT NOT NULL, user_id INT NOT NULL, name VARCHAR(100) NOT NULL, is_default TINYINT(1) DEFAULT 0 NOT NULL, is_private TINYINT(1) DEFAULT 0 NOT NULL, created_at DATETIME NOT NULL COMMENT \'(DC2Type:datetime_immutable)\', updated_at DATETIME NOT NULL COMMENT \'(DC2Type:datetime_immutable)\', description LONGTEXT DEFAULT NULL, INDEX IDX_9CE12A31A76ED395 (user_id), PRIMARY KEY(id)) DEFAULT CHARACTER SET utf8mb4 COLLATE `utf8mb4_unicode_ci` ENGINE = InnoDB');
        $this->addSql('CREATE TABLE wishlist_item (id INT AUTO_INCREMENT NOT NULL, wishlist_id INT NOT NULL, product_id INT NOT NULL, quantity INT NOT NULL, variant_data JSON DEFAULT NULL, note LONGTEXT DEFAULT NULL, added_at DATETIME NOT NULL COMMENT \'(DC2Type:datetime_immutable)\', priority INT DEFAULT 1 NOT NULL, reserved TINYINT(1) DEFAULT 0 NOT NULL, reserved_by VARCHAR(255) DEFAULT NULL, INDEX IDX_6424F4E8FB8E54CD (wishlist_id), INDEX IDX_6424F4E84584665A (product_id), PRIMARY KEY(id)) DEFAULT CHARACTER SET utf8mb4 COLLATE `utf8mb4_unicode_ci` ENGINE = InnoDB');
        $this->addSql('CREATE TABLE messenger_messages (id BIGINT AUTO_INCREMENT NOT NULL, body LONGTEXT NOT NULL, headers LONGTEXT NOT NULL, queue_name VARCHAR(190) NOT NULL, created_at DATETIME NOT NULL COMMENT \'(DC2Type:datetime_immutable)\', available_at DATETIME NOT NULL COMMENT \'(DC2Type:datetime_immutable)\', delivered_at DATETIME DEFAULT NULL COMMENT \'(DC2Type:datetime_immutable)\', INDEX IDX_75EA56E0FB7336F0 (queue_name), INDEX IDX_75EA56E0E3BD61CE (available_at), INDEX IDX_75EA56E016BA31DB (delivered_at), PRIMARY KEY(id)) DEFAULT CHARACTER SET utf8mb4 COLLATE `utf8mb4_unicode_ci` ENGINE = InnoDB');
        $this->addSql('ALTER TABLE address ADD CONSTRAINT FK_D4E6F81A76ED395 FOREIGN KEY (user_id) REFERENCES `user` (id)');
        $this->addSql('ALTER TABLE analytics ADD CONSTRAINT FK_EAC2E688A76ED395 FOREIGN KEY (user_id) REFERENCES `user` (id)');
        $this->addSql('ALTER TABLE cart ADD CONSTRAINT FK_BA388B7A76ED395 FOREIGN KEY (user_id) REFERENCES `user` (id)');
        $this->addSql('ALTER TABLE cart_item ADD CONSTRAINT FK_F0FE25271AD5CDBF FOREIGN KEY (cart_id) REFERENCES cart (id) ON DELETE CASCADE');
        $this->addSql('ALTER TABLE cart_item ADD CONSTRAINT FK_F0FE25274584665A FOREIGN KEY (product_id) REFERENCES products (id)');
        $this->addSql('ALTER TABLE category ADD CONSTRAINT FK_64C19C1727ACA70 FOREIGN KEY (parent_id) REFERENCES category (id)');
        $this->addSql('ALTER TABLE coupon_product ADD CONSTRAINT FK_3C22473B66C5951B FOREIGN KEY (coupon_id) REFERENCES coupon (id) ON DELETE CASCADE');
        $this->addSql('ALTER TABLE coupon_product ADD CONSTRAINT FK_3C22473B4584665A FOREIGN KEY (product_id) REFERENCES products (id) ON DELETE CASCADE');
        $this->addSql('ALTER TABLE coupon_category ADD CONSTRAINT FK_1FCF47F366C5951B FOREIGN KEY (coupon_id) REFERENCES coupon (id) ON DELETE CASCADE');
        $this->addSql('ALTER TABLE coupon_category ADD CONSTRAINT FK_1FCF47F312469DE2 FOREIGN KEY (category_id) REFERENCES category (id) ON DELETE CASCADE');
        $this->addSql('ALTER TABLE funnel_page ADD CONSTRAINT FK_BBF3D6B17D958642 FOREIGN KEY (funnel_id) REFERENCES funnel (id)');
        $this->addSql('ALTER TABLE inventory ADD CONSTRAINT FK_B12D4A364584665A FOREIGN KEY (product_id) REFERENCES products (id)');
        $this->addSql('ALTER TABLE inventory ADD CONSTRAINT FK_B12D4A363B69A9AF FOREIGN KEY (variant_id) REFERENCES product_variant (id)');
        $this->addSql('ALTER TABLE kycdocument ADD CONSTRAINT FK_CA8BE6BCA76ED395 FOREIGN KEY (user_id) REFERENCES `user` (id)');
        $this->addSql('ALTER TABLE live_stream ADD CONSTRAINT FK_93BF08C825F432AD FOREIGN KEY (streamer_id) REFERENCES `user` (id)');
        $this->addSql('ALTER TABLE live_stream_product ADD CONSTRAINT FK_40940B556AFA264E FOREIGN KEY (live_stream_id) REFERENCES live_stream (id) ON DELETE CASCADE');
        $this->addSql('ALTER TABLE live_stream_product ADD CONSTRAINT FK_40940B554584665A FOREIGN KEY (product_id) REFERENCES products (id) ON DELETE CASCADE');
        $this->addSql('ALTER TABLE live_stream_message ADD CONSTRAINT FK_25633F876AFA264E FOREIGN KEY (live_stream_id) REFERENCES live_stream (id)');
        $this->addSql('ALTER TABLE live_stream_message ADD CONSTRAINT FK_25633F87A76ED395 FOREIGN KEY (user_id) REFERENCES `user` (id)');
        $this->addSql('ALTER TABLE live_stream_message ADD CONSTRAINT FK_25633F8714399779 FOREIGN KEY (parent_message_id) REFERENCES live_stream_message (id)');
        $this->addSql('ALTER TABLE live_stream_viewer ADD CONSTRAINT FK_D4ACC9D86AFA264E FOREIGN KEY (live_stream_id) REFERENCES live_stream (id)');
        $this->addSql('ALTER TABLE live_stream_viewer ADD CONSTRAINT FK_D4ACC9D8A76ED395 FOREIGN KEY (user_id) REFERENCES `user` (id)');
        $this->addSql('ALTER TABLE messages ADD CONSTRAINT FK_DB021E96F624B39D FOREIGN KEY (sender_id) REFERENCES `user` (id)');
        $this->addSql('ALTER TABLE messages ADD CONSTRAINT FK_DB021E96CD53EDB6 FOREIGN KEY (receiver_id) REFERENCES `user` (id)');
        $this->addSql('ALTER TABLE messages ADD CONSTRAINT FK_DB021E9614399779 FOREIGN KEY (parent_message_id) REFERENCES messages (id)');
        $this->addSql('ALTER TABLE notification ADD CONSTRAINT FK_BF5476CAA76ED395 FOREIGN KEY (user_id) REFERENCES `user` (id)');
        $this->addSql('ALTER TABLE `order` ADD CONSTRAINT FK_F5299398A76ED395 FOREIGN KEY (user_id) REFERENCES `user` (id)');
        $this->addSql('ALTER TABLE `order` ADD CONSTRAINT FK_F52993984D4CFF2B FOREIGN KEY (shipping_address_id) REFERENCES address (id)');
        $this->addSql('ALTER TABLE `order` ADD CONSTRAINT FK_F529939879D0C0E4 FOREIGN KEY (billing_address_id) REFERENCES address (id)');
        $this->addSql('ALTER TABLE order_item ADD CONSTRAINT FK_52EA1F098D9F6D38 FOREIGN KEY (order_id) REFERENCES `order` (id) ON DELETE CASCADE');
        $this->addSql('ALTER TABLE order_item ADD CONSTRAINT FK_52EA1F094584665A FOREIGN KEY (product_id) REFERENCES products (id)');
        $this->addSql('ALTER TABLE order_item ADD CONSTRAINT FK_52EA1F093B69A9AF FOREIGN KEY (variant_id) REFERENCES product_variant (id)');
        $this->addSql('ALTER TABLE payment ADD CONSTRAINT FK_6D28840D8D9F6D38 FOREIGN KEY (order_id) REFERENCES `order` (id)');
        $this->addSql('ALTER TABLE product_variant ADD CONSTRAINT FK_209AA41D4584665A FOREIGN KEY (product_id) REFERENCES products (id) ON DELETE CASCADE');
        $this->addSql('ALTER TABLE products ADD CONSTRAINT FK_B3BA5A5A2ADD6D8C FOREIGN KEY (supplier_id) REFERENCES `user` (id)');
        $this->addSql('ALTER TABLE product_categories ADD CONSTRAINT FK_A99419434584665A FOREIGN KEY (product_id) REFERENCES products (id) ON DELETE CASCADE');
        $this->addSql('ALTER TABLE product_categories ADD CONSTRAINT FK_A994194312469DE2 FOREIGN KEY (category_id) REFERENCES category (id) ON DELETE CASCADE');
        $this->addSql('ALTER TABLE promotion_product ADD CONSTRAINT FK_8B37F297139DF194 FOREIGN KEY (promotion_id) REFERENCES promotion (id) ON DELETE CASCADE');
        $this->addSql('ALTER TABLE promotion_product ADD CONSTRAINT FK_8B37F2974584665A FOREIGN KEY (product_id) REFERENCES products (id) ON DELETE CASCADE');
        $this->addSql('ALTER TABLE promotion_category ADD CONSTRAINT FK_C018BD85139DF194 FOREIGN KEY (promotion_id) REFERENCES promotion (id) ON DELETE CASCADE');
        $this->addSql('ALTER TABLE promotion_category ADD CONSTRAINT FK_C018BD8512469DE2 FOREIGN KEY (category_id) REFERENCES category (id) ON DELETE CASCADE');
        $this->addSql('ALTER TABLE recurring_payment ADD CONSTRAINT FK_B5DE1184A76ED395 FOREIGN KEY (user_id) REFERENCES `user` (id)');
        $this->addSql('ALTER TABLE recurring_payment ADD CONSTRAINT FK_B5DE11849A1887DC FOREIGN KEY (subscription_id) REFERENCES subscription (id)');
        $this->addSql('ALTER TABLE review ADD CONSTRAINT FK_794381C6A76ED395 FOREIGN KEY (user_id) REFERENCES `user` (id)');
        $this->addSql('ALTER TABLE review ADD CONSTRAINT FK_794381C64584665A FOREIGN KEY (product_id) REFERENCES products (id)');
        $this->addSql('ALTER TABLE review_helpful_vote ADD CONSTRAINT FK_48A1C03E2E969B FOREIGN KEY (review_id) REFERENCES review (id) ON DELETE CASCADE');
        $this->addSql('ALTER TABLE review_helpful_vote ADD CONSTRAINT FK_48A1C0A76ED395 FOREIGN KEY (user_id) REFERENCES `user` (id)');
        $this->addSql('ALTER TABLE social_share ADD CONSTRAINT FK_A59629C8A76ED395 FOREIGN KEY (user_id) REFERENCES `user` (id)');
        $this->addSql('ALTER TABLE subscription ADD CONSTRAINT FK_A3C664D3A76ED395 FOREIGN KEY (user_id) REFERENCES `user` (id) ON DELETE CASCADE');
        $this->addSql('ALTER TABLE support_message ADD CONSTRAINT FK_B883883700047D2 FOREIGN KEY (ticket_id) REFERENCES support_ticket (id) ON DELETE CASCADE');
        $this->addSql('ALTER TABLE support_message ADD CONSTRAINT FK_B883883F624B39D FOREIGN KEY (sender_id) REFERENCES `user` (id)');
        $this->addSql('ALTER TABLE support_ticket ADD CONSTRAINT FK_1F5A4D53A76ED395 FOREIGN KEY (user_id) REFERENCES `user` (id)');
        $this->addSql('ALTER TABLE support_ticket ADD CONSTRAINT FK_1F5A4D53F4BD7827 FOREIGN KEY (assigned_to_id) REFERENCES `user` (id)');
        $this->addSql('ALTER TABLE user_settings ADD CONSTRAINT FK_5C844C5A76ED395 FOREIGN KEY (user_id) REFERENCES `user` (id) ON DELETE CASCADE');
        $this->addSql('ALTER TABLE wishlist ADD CONSTRAINT FK_9CE12A31A76ED395 FOREIGN KEY (user_id) REFERENCES `user` (id) ON DELETE CASCADE');
        $this->addSql('ALTER TABLE wishlist_item ADD CONSTRAINT FK_6424F4E8FB8E54CD FOREIGN KEY (wishlist_id) REFERENCES wishlist (id) ON DELETE CASCADE');
        $this->addSql('ALTER TABLE wishlist_item ADD CONSTRAINT FK_6424F4E84584665A FOREIGN KEY (product_id) REFERENCES products (id)');
    }

    public function down(Schema $schema): void
    {
        // this down() migration is auto-generated, please modify it to your needs
        $this->addSql('ALTER TABLE address DROP FOREIGN KEY FK_D4E6F81A76ED395');
        $this->addSql('ALTER TABLE analytics DROP FOREIGN KEY FK_EAC2E688A76ED395');
        $this->addSql('ALTER TABLE cart DROP FOREIGN KEY FK_BA388B7A76ED395');
        $this->addSql('ALTER TABLE cart_item DROP FOREIGN KEY FK_F0FE25271AD5CDBF');
        $this->addSql('ALTER TABLE cart_item DROP FOREIGN KEY FK_F0FE25274584665A');
        $this->addSql('ALTER TABLE category DROP FOREIGN KEY FK_64C19C1727ACA70');
        $this->addSql('ALTER TABLE coupon_product DROP FOREIGN KEY FK_3C22473B66C5951B');
        $this->addSql('ALTER TABLE coupon_product DROP FOREIGN KEY FK_3C22473B4584665A');
        $this->addSql('ALTER TABLE coupon_category DROP FOREIGN KEY FK_1FCF47F366C5951B');
        $this->addSql('ALTER TABLE coupon_category DROP FOREIGN KEY FK_1FCF47F312469DE2');
        $this->addSql('ALTER TABLE funnel_page DROP FOREIGN KEY FK_BBF3D6B17D958642');
        $this->addSql('ALTER TABLE inventory DROP FOREIGN KEY FK_B12D4A364584665A');
        $this->addSql('ALTER TABLE inventory DROP FOREIGN KEY FK_B12D4A363B69A9AF');
        $this->addSql('ALTER TABLE kycdocument DROP FOREIGN KEY FK_CA8BE6BCA76ED395');
        $this->addSql('ALTER TABLE live_stream DROP FOREIGN KEY FK_93BF08C825F432AD');
        $this->addSql('ALTER TABLE live_stream_product DROP FOREIGN KEY FK_40940B556AFA264E');
        $this->addSql('ALTER TABLE live_stream_product DROP FOREIGN KEY FK_40940B554584665A');
        $this->addSql('ALTER TABLE live_stream_message DROP FOREIGN KEY FK_25633F876AFA264E');
        $this->addSql('ALTER TABLE live_stream_message DROP FOREIGN KEY FK_25633F87A76ED395');
        $this->addSql('ALTER TABLE live_stream_message DROP FOREIGN KEY FK_25633F8714399779');
        $this->addSql('ALTER TABLE live_stream_viewer DROP FOREIGN KEY FK_D4ACC9D86AFA264E');
        $this->addSql('ALTER TABLE live_stream_viewer DROP FOREIGN KEY FK_D4ACC9D8A76ED395');
        $this->addSql('ALTER TABLE messages DROP FOREIGN KEY FK_DB021E96F624B39D');
        $this->addSql('ALTER TABLE messages DROP FOREIGN KEY FK_DB021E96CD53EDB6');
        $this->addSql('ALTER TABLE messages DROP FOREIGN KEY FK_DB021E9614399779');
        $this->addSql('ALTER TABLE notification DROP FOREIGN KEY FK_BF5476CAA76ED395');
        $this->addSql('ALTER TABLE `order` DROP FOREIGN KEY FK_F5299398A76ED395');
        $this->addSql('ALTER TABLE `order` DROP FOREIGN KEY FK_F52993984D4CFF2B');
        $this->addSql('ALTER TABLE `order` DROP FOREIGN KEY FK_F529939879D0C0E4');
        $this->addSql('ALTER TABLE order_item DROP FOREIGN KEY FK_52EA1F098D9F6D38');
        $this->addSql('ALTER TABLE order_item DROP FOREIGN KEY FK_52EA1F094584665A');
        $this->addSql('ALTER TABLE order_item DROP FOREIGN KEY FK_52EA1F093B69A9AF');
        $this->addSql('ALTER TABLE payment DROP FOREIGN KEY FK_6D28840D8D9F6D38');
        $this->addSql('ALTER TABLE product_variant DROP FOREIGN KEY FK_209AA41D4584665A');
        $this->addSql('ALTER TABLE products DROP FOREIGN KEY FK_B3BA5A5A2ADD6D8C');
        $this->addSql('ALTER TABLE product_categories DROP FOREIGN KEY FK_A99419434584665A');
        $this->addSql('ALTER TABLE product_categories DROP FOREIGN KEY FK_A994194312469DE2');
        $this->addSql('ALTER TABLE promotion_product DROP FOREIGN KEY FK_8B37F297139DF194');
        $this->addSql('ALTER TABLE promotion_product DROP FOREIGN KEY FK_8B37F2974584665A');
        $this->addSql('ALTER TABLE promotion_category DROP FOREIGN KEY FK_C018BD85139DF194');
        $this->addSql('ALTER TABLE promotion_category DROP FOREIGN KEY FK_C018BD8512469DE2');
        $this->addSql('ALTER TABLE recurring_payment DROP FOREIGN KEY FK_B5DE1184A76ED395');
        $this->addSql('ALTER TABLE recurring_payment DROP FOREIGN KEY FK_B5DE11849A1887DC');
        $this->addSql('ALTER TABLE review DROP FOREIGN KEY FK_794381C6A76ED395');
        $this->addSql('ALTER TABLE review DROP FOREIGN KEY FK_794381C64584665A');
        $this->addSql('ALTER TABLE review_helpful_vote DROP FOREIGN KEY FK_48A1C03E2E969B');
        $this->addSql('ALTER TABLE review_helpful_vote DROP FOREIGN KEY FK_48A1C0A76ED395');
        $this->addSql('ALTER TABLE social_share DROP FOREIGN KEY FK_A59629C8A76ED395');
        $this->addSql('ALTER TABLE subscription DROP FOREIGN KEY FK_A3C664D3A76ED395');
        $this->addSql('ALTER TABLE support_message DROP FOREIGN KEY FK_B883883700047D2');
        $this->addSql('ALTER TABLE support_message DROP FOREIGN KEY FK_B883883F624B39D');
        $this->addSql('ALTER TABLE support_ticket DROP FOREIGN KEY FK_1F5A4D53A76ED395');
        $this->addSql('ALTER TABLE support_ticket DROP FOREIGN KEY FK_1F5A4D53F4BD7827');
        $this->addSql('ALTER TABLE user_settings DROP FOREIGN KEY FK_5C844C5A76ED395');
        $this->addSql('ALTER TABLE wishlist DROP FOREIGN KEY FK_9CE12A31A76ED395');
        $this->addSql('ALTER TABLE wishlist_item DROP FOREIGN KEY FK_6424F4E8FB8E54CD');
        $this->addSql('ALTER TABLE wishlist_item DROP FOREIGN KEY FK_6424F4E84584665A');
        $this->addSql('DROP TABLE address');
        $this->addSql('DROP TABLE analytics');
        $this->addSql('DROP TABLE cart');
        $this->addSql('DROP TABLE cart_item');
        $this->addSql('DROP TABLE category');
        $this->addSql('DROP TABLE coupon');
        $this->addSql('DROP TABLE coupon_product');
        $this->addSql('DROP TABLE coupon_category');
        $this->addSql('DROP TABLE funnel');
        $this->addSql('DROP TABLE funnel_page');
        $this->addSql('DROP TABLE inventory');
        $this->addSql('DROP TABLE kycdocument');
        $this->addSql('DROP TABLE live_stream');
        $this->addSql('DROP TABLE live_stream_product');
        $this->addSql('DROP TABLE live_stream_message');
        $this->addSql('DROP TABLE live_stream_viewer');
        $this->addSql('DROP TABLE messages');
        $this->addSql('DROP TABLE notification');
        $this->addSql('DROP TABLE `order`');
        $this->addSql('DROP TABLE order_item');
        $this->addSql('DROP TABLE payment');
        $this->addSql('DROP TABLE product_variant');
        $this->addSql('DROP TABLE products');
        $this->addSql('DROP TABLE product_categories');
        $this->addSql('DROP TABLE promotion');
        $this->addSql('DROP TABLE promotion_product');
        $this->addSql('DROP TABLE promotion_category');
        $this->addSql('DROP TABLE recurring_payment');
        $this->addSql('DROP TABLE review');
        $this->addSql('DROP TABLE review_helpful_vote');
        $this->addSql('DROP TABLE shipping_method');
        $this->addSql('DROP TABLE social_share');
        $this->addSql('DROP TABLE subscription');
        $this->addSql('DROP TABLE support_message');
        $this->addSql('DROP TABLE support_ticket');
        $this->addSql('DROP TABLE `user`');
        $this->addSql('DROP TABLE user_settings');
        $this->addSql('DROP TABLE wishlist');
        $this->addSql('DROP TABLE wishlist_item');
        $this->addSql('DROP TABLE messenger_messages');
    }
}
