<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

final class Version20261217000100 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Initial ProfilATS SaaS relational schema (MySQL 8, UUIDv7 BINARY(16), utf8mb4)';
    }

    public function up(Schema $schema): void
    {
        $this->addSql('CREATE TABLE audit_logs (
            id BINARY(16) NOT NULL,
            actor_user_id BINARY(16) DEFAULT NULL,
            target_user_id BINARY(16) DEFAULT NULL,
            action VARCHAR(100) NOT NULL,
            resource_type VARCHAR(80) NOT NULL,
            resource_id VARCHAR(64) DEFAULT NULL,
            ip_hash VARCHAR(64) NOT NULL,
            metadata_json JSON NOT NULL,
            severity VARCHAR(20) NOT NULL,
            created_at DATETIME NOT NULL,
            INDEX idx_audit_action_created (action, created_at),
            INDEX idx_audit_actor (actor_user_id),
            INDEX idx_audit_target (target_user_id),
            PRIMARY KEY(id)
        ) DEFAULT CHARACTER SET utf8mb4 COLLATE `utf8mb4_unicode_ci` ENGINE = InnoDB');

        $this->addSql('CREATE TABLE permissions (
            id BINARY(16) NOT NULL,
            code VARCHAR(100) NOT NULL,
            description VARCHAR(255) NOT NULL,
            UNIQUE INDEX uniq_permission_code (code),
            PRIMARY KEY(id)
        ) DEFAULT CHARACTER SET utf8mb4 COLLATE `utf8mb4_unicode_ci` ENGINE = InnoDB');

        $this->addSql('CREATE TABLE roles (
            id BINARY(16) NOT NULL,
            code VARCHAR(64) NOT NULL,
            label VARCHAR(100) NOT NULL,
            UNIQUE INDEX uniq_role_code (code),
            PRIMARY KEY(id)
        ) DEFAULT CHARACTER SET utf8mb4 COLLATE `utf8mb4_unicode_ci` ENGINE = InnoDB');

        $this->addSql('CREATE TABLE role_permissions (
            role_id BINARY(16) NOT NULL,
            permission_id BINARY(16) NOT NULL,
            PRIMARY KEY(role_id, permission_id),
            CONSTRAINT fk_rp_role FOREIGN KEY (role_id) REFERENCES roles (id) ON DELETE CASCADE,
            CONSTRAINT fk_rp_perm FOREIGN KEY (permission_id) REFERENCES permissions (id) ON DELETE CASCADE
        ) DEFAULT CHARACTER SET utf8mb4 COLLATE `utf8mb4_unicode_ci` ENGINE = InnoDB');

        $this->addSql('CREATE TABLE users (
            id BINARY(16) NOT NULL,
            email VARCHAR(180) NOT NULL,
            password_hash VARCHAR(255) NOT NULL,
            status VARCHAR(30) NOT NULL,
            email_verification_token_hash VARCHAR(64) DEFAULT NULL,
            email_verification_expires_at DATETIME DEFAULT NULL,
            email_verified_at DATETIME DEFAULT NULL,
            password_reset_token_hash VARCHAR(64) DEFAULT NULL,
            password_reset_expires_at DATETIME DEFAULT NULL,
            suspension_reason VARCHAR(255) DEFAULT NULL,
            deleted_at DATETIME DEFAULT NULL,
            created_at DATETIME NOT NULL,
            updated_at DATETIME NOT NULL,
            UNIQUE INDEX uniq_user_email (email),
            INDEX idx_user_status (status),
            PRIMARY KEY(id)
        ) DEFAULT CHARACTER SET utf8mb4 COLLATE `utf8mb4_unicode_ci` ENGINE = InnoDB');

        $this->addSql('CREATE TABLE user_roles (
            user_id BINARY(16) NOT NULL,
            role_id BINARY(16) NOT NULL,
            PRIMARY KEY(user_id, role_id),
            CONSTRAINT fk_ur_user FOREIGN KEY (user_id) REFERENCES users (id) ON DELETE CASCADE,
            CONSTRAINT fk_ur_role FOREIGN KEY (role_id) REFERENCES roles (id) ON DELETE CASCADE
        ) DEFAULT CHARACTER SET utf8mb4 COLLATE `utf8mb4_unicode_ci` ENGINE = InnoDB');

        $this->addSql('CREATE TABLE user_profiles (
            id BINARY(16) NOT NULL,
            user_id BINARY(16) NOT NULL,
            first_name VARCHAR(80) NOT NULL,
            last_name VARCHAR(80) NOT NULL,
            locale VARCHAR(5) NOT NULL,
            default_target_role VARCHAR(120) DEFAULT NULL,
            consent_terms_at DATETIME NOT NULL,
            consent_ai_at DATETIME DEFAULT NULL,
            updated_at DATETIME NOT NULL,
            UNIQUE INDEX uniq_profile_user (user_id),
            PRIMARY KEY(id),
            CONSTRAINT fk_profile_user FOREIGN KEY (user_id) REFERENCES users (id) ON DELETE CASCADE
        ) DEFAULT CHARACTER SET utf8mb4 COLLATE `utf8mb4_unicode_ci` ENGINE = InnoDB');

        $this->addSql('CREATE TABLE refresh_tokens (
            id BINARY(16) NOT NULL,
            user_id BINARY(16) NOT NULL,
            token_hash VARCHAR(64) NOT NULL,
            family_id BINARY(16) NOT NULL,
            device_label VARCHAR(120) NOT NULL,
            ip_hash VARCHAR(64) NOT NULL,
            used_at DATETIME DEFAULT NULL,
            revoked_at DATETIME DEFAULT NULL,
            expires_at DATETIME NOT NULL,
            created_at DATETIME NOT NULL,
            UNIQUE INDEX uniq_refresh_token_hash (token_hash),
            INDEX idx_refresh_family (family_id),
            INDEX idx_refresh_expires (expires_at),
            PRIMARY KEY(id),
            CONSTRAINT fk_rt_user FOREIGN KEY (user_id) REFERENCES users (id) ON DELETE CASCADE
        ) DEFAULT CHARACTER SET utf8mb4 COLLATE `utf8mb4_unicode_ci` ENGINE = InnoDB');

        $this->addSql('CREATE TABLE uploaded_files (
            id BINARY(16) NOT NULL,
            user_id BINARY(16) NOT NULL,
            storage_key VARCHAR(120) NOT NULL,
            mime_type VARCHAR(64) NOT NULL,
            size_bytes INT NOT NULL,
            width INT NOT NULL,
            height INT NOT NULL,
            purpose VARCHAR(40) NOT NULL,
            created_at DATETIME NOT NULL,
            UNIQUE INDEX uniq_uploaded_storage_key (storage_key),
            PRIMARY KEY(id),
            CONSTRAINT fk_uf_user FOREIGN KEY (user_id) REFERENCES users (id) ON DELETE CASCADE
        ) DEFAULT CHARACTER SET utf8mb4 COLLATE `utf8mb4_unicode_ci` ENGINE = InnoDB');

        $this->addSql('CREATE TABLE resume_templates (
            id BINARY(16) NOT NULL,
            code VARCHAR(64) NOT NULL,
            name VARCHAR(100) NOT NULL,
            description VARCHAR(255) NOT NULL,
            required_tier VARCHAR(20) NOT NULL,
            is_active TINYINT(1) NOT NULL,
            layout_config_json JSON NOT NULL,
            allowed_colors_json JSON NOT NULL,
            allowed_fonts_json JSON NOT NULL,
            created_at DATETIME NOT NULL,
            UNIQUE INDEX uniq_template_code (code),
            INDEX idx_template_tier_active (required_tier, is_active),
            PRIMARY KEY(id)
        ) DEFAULT CHARACTER SET utf8mb4 COLLATE `utf8mb4_unicode_ci` ENGINE = InnoDB');

        $this->addSql('CREATE TABLE resumes (
            id BINARY(16) NOT NULL,
            user_id BINARY(16) NOT NULL,
            template_id BINARY(16) NOT NULL,
            title VARCHAR(140) NOT NULL,
            target_role VARCHAR(140) DEFAULT NULL,
            locale VARCHAR(5) NOT NULL,
            accent_color VARCHAR(16) NOT NULL,
            font_family VARCHAR(40) NOT NULL,
            font_size_pt SMALLINT NOT NULL,
            current_version INT NOT NULL,
            created_at DATETIME NOT NULL,
            updated_at DATETIME NOT NULL,
            INDEX idx_resume_user_updated (user_id, updated_at),
            PRIMARY KEY(id),
            CONSTRAINT fk_resume_user FOREIGN KEY (user_id) REFERENCES users (id) ON DELETE CASCADE,
            CONSTRAINT fk_resume_template FOREIGN KEY (template_id) REFERENCES resume_templates (id)
        ) DEFAULT CHARACTER SET utf8mb4 COLLATE `utf8mb4_unicode_ci` ENGINE = InnoDB');

        $this->addSql('CREATE TABLE resume_versions (
            id BINARY(16) NOT NULL,
            resume_id BINARY(16) NOT NULL,
            version_number INT NOT NULL,
            label VARCHAR(120) NOT NULL,
            snapshot_json JSON NOT NULL,
            created_at DATETIME NOT NULL,
            UNIQUE INDEX uniq_resume_version_number (resume_id, version_number),
            PRIMARY KEY(id),
            CONSTRAINT fk_rv_resume FOREIGN KEY (resume_id) REFERENCES resumes (id) ON DELETE CASCADE
        ) DEFAULT CHARACTER SET utf8mb4 COLLATE `utf8mb4_unicode_ci` ENGINE = InnoDB');

        $this->addSql('CREATE TABLE resume_sections (
            id BINARY(16) NOT NULL,
            resume_id BINARY(16) NOT NULL,
            type VARCHAR(30) NOT NULL,
            title VARCHAR(100) NOT NULL,
            position INT NOT NULL,
            is_visible TINYINT(1) NOT NULL,
            custom_items_json JSON NOT NULL,
            INDEX idx_section_resume_pos (resume_id, position),
            PRIMARY KEY(id),
            CONSTRAINT fk_rs_resume FOREIGN KEY (resume_id) REFERENCES resumes (id) ON DELETE CASCADE
        ) DEFAULT CHARACTER SET utf8mb4 COLLATE `utf8mb4_unicode_ci` ENGINE = InnoDB');

        $this->addSql('CREATE TABLE personal_information (
            id BINARY(16) NOT NULL,
            resume_id BINARY(16) NOT NULL,
            photo_file_id BINARY(16) DEFAULT NULL,
            full_name VARCHAR(120) NOT NULL,
            professional_title VARCHAR(140) NOT NULL,
            email VARCHAR(180) NOT NULL,
            phone VARCHAR(40) NOT NULL,
            city VARCHAR(100) NOT NULL,
            country VARCHAR(100) NOT NULL,
            linkedin_url VARCHAR(255) DEFAULT NULL,
            portfolio_url VARCHAR(255) DEFAULT NULL,
            summary LONGTEXT NOT NULL,
            UNIQUE INDEX uniq_pi_resume (resume_id),
            PRIMARY KEY(id),
            CONSTRAINT fk_pi_resume FOREIGN KEY (resume_id) REFERENCES resumes (id) ON DELETE CASCADE,
            CONSTRAINT fk_pi_photo FOREIGN KEY (photo_file_id) REFERENCES uploaded_files (id) ON DELETE SET NULL
        ) DEFAULT CHARACTER SET utf8mb4 COLLATE `utf8mb4_unicode_ci` ENGINE = InnoDB');

        $this->addSql('CREATE TABLE experiences (
            id BINARY(16) NOT NULL,
            resume_id BINARY(16) NOT NULL,
            job_title VARCHAR(140) NOT NULL,
            company_name VARCHAR(140) NOT NULL,
            location VARCHAR(120) NOT NULL,
            start_date DATE NOT NULL,
            end_date DATE DEFAULT NULL,
            is_current TINYINT(1) NOT NULL,
            description LONGTEXT NOT NULL,
            achievements_json JSON NOT NULL,
            position INT NOT NULL,
            INDEX idx_exp_resume_date (resume_id, start_date),
            PRIMARY KEY(id),
            CONSTRAINT fk_exp_resume FOREIGN KEY (resume_id) REFERENCES resumes (id) ON DELETE CASCADE
        ) DEFAULT CHARACTER SET utf8mb4 COLLATE `utf8mb4_unicode_ci` ENGINE = InnoDB');

        $this->addSql('CREATE TABLE educations (
            id BINARY(16) NOT NULL,
            resume_id BINARY(16) NOT NULL,
            degree VARCHAR(140) NOT NULL,
            institution VARCHAR(140) NOT NULL,
            field_of_study VARCHAR(140) NOT NULL,
            start_date DATE NOT NULL,
            end_date DATE DEFAULT NULL,
            is_current TINYINT(1) NOT NULL,
            description LONGTEXT NOT NULL,
            position INT NOT NULL,
            INDEX idx_edu_resume_date (resume_id, start_date),
            PRIMARY KEY(id),
            CONSTRAINT fk_edu_resume FOREIGN KEY (resume_id) REFERENCES resumes (id) ON DELETE CASCADE
        ) DEFAULT CHARACTER SET utf8mb4 COLLATE `utf8mb4_unicode_ci` ENGINE = InnoDB');

        $this->addSql('CREATE TABLE skills (
            id BINARY(16) NOT NULL,
            resume_id BINARY(16) NOT NULL,
            name VARCHAR(100) NOT NULL,
            category VARCHAR(64) NOT NULL,
            level VARCHAR(40) NOT NULL,
            position INT NOT NULL,
            PRIMARY KEY(id),
            CONSTRAINT fk_skill_resume FOREIGN KEY (resume_id) REFERENCES resumes (id) ON DELETE CASCADE
        ) DEFAULT CHARACTER SET utf8mb4 COLLATE `utf8mb4_unicode_ci` ENGINE = InnoDB');

        $this->addSql('CREATE TABLE certifications (
            id BINARY(16) NOT NULL,
            resume_id BINARY(16) NOT NULL,
            name VARCHAR(140) NOT NULL,
            issuer VARCHAR(120) NOT NULL,
            issued_at DATE DEFAULT NULL,
            expires_at DATE DEFAULT NULL,
            credential_id VARCHAR(100) DEFAULT NULL,
            position INT NOT NULL,
            PRIMARY KEY(id),
            CONSTRAINT fk_cert_resume FOREIGN KEY (resume_id) REFERENCES resumes (id) ON DELETE CASCADE
        ) DEFAULT CHARACTER SET utf8mb4 COLLATE `utf8mb4_unicode_ci` ENGINE = InnoDB');

        $this->addSql('CREATE TABLE languages (
            id BINARY(16) NOT NULL,
            resume_id BINARY(16) NOT NULL,
            name VARCHAR(80) NOT NULL,
            proficiency VARCHAR(40) NOT NULL,
            position INT NOT NULL,
            PRIMARY KEY(id),
            CONSTRAINT fk_lang_resume FOREIGN KEY (resume_id) REFERENCES resumes (id) ON DELETE CASCADE
        ) DEFAULT CHARACTER SET utf8mb4 COLLATE `utf8mb4_unicode_ci` ENGINE = InnoDB');

        $this->addSql('CREATE TABLE projects (
            id BINARY(16) NOT NULL,
            resume_id BINARY(16) NOT NULL,
            name VARCHAR(140) NOT NULL,
            role VARCHAR(100) NOT NULL,
            url VARCHAR(255) DEFAULT NULL,
            start_date DATE DEFAULT NULL,
            end_date DATE DEFAULT NULL,
            description LONGTEXT NOT NULL,
            position INT NOT NULL,
            PRIMARY KEY(id),
            CONSTRAINT fk_proj_resume FOREIGN KEY (resume_id) REFERENCES resumes (id) ON DELETE CASCADE
        ) DEFAULT CHARACTER SET utf8mb4 COLLATE `utf8mb4_unicode_ci` ENGINE = InnoDB');

        $this->addSql('CREATE TABLE job_offers (
            id BINARY(16) NOT NULL,
            user_id BINARY(16) NOT NULL,
            title VARCHAR(160) NOT NULL,
            company_name VARCHAR(140) NOT NULL,
            raw_text LONGTEXT NOT NULL,
            source_url VARCHAR(500) DEFAULT NULL,
            created_at DATETIME NOT NULL,
            INDEX idx_job_offer_user (user_id, created_at),
            PRIMARY KEY(id),
            CONSTRAINT fk_jo_user FOREIGN KEY (user_id) REFERENCES users (id) ON DELETE CASCADE
        ) DEFAULT CHARACTER SET utf8mb4 COLLATE `utf8mb4_unicode_ci` ENGINE = InnoDB');

        $this->addSql('CREATE TABLE keywords (
            id BINARY(16) NOT NULL,
            canonical_name VARCHAR(100) NOT NULL,
            category VARCHAR(40) NOT NULL,
            aliases_json JSON NOT NULL,
            is_active TINYINT(1) NOT NULL,
            UNIQUE INDEX uniq_keyword_canonical (canonical_name),
            INDEX idx_keyword_category (category, is_active),
            PRIMARY KEY(id)
        ) DEFAULT CHARACTER SET utf8mb4 COLLATE `utf8mb4_unicode_ci` ENGINE = InnoDB');

        $this->addSql('CREATE TABLE job_analyses (
            id BINARY(16) NOT NULL,
            user_id BINARY(16) NOT NULL,
            resume_id BINARY(16) NOT NULL,
            job_offer_id BINARY(16) NOT NULL,
            extracted_job_title VARCHAR(160) NOT NULL,
            coverage_score SMALLINT NOT NULL,
            required_skills_json JSON NOT NULL,
            preferred_skills_json JSON NOT NULL,
            matched_keywords_json JSON NOT NULL,
            missing_keywords_json JSON NOT NULL,
            partial_keywords_json JSON NOT NULL,
            recommendations_json JSON NOT NULL,
            score_explanation_json JSON NOT NULL,
            created_at DATETIME NOT NULL,
            INDEX idx_analysis_user_created (user_id, created_at),
            PRIMARY KEY(id),
            CONSTRAINT fk_ja_user FOREIGN KEY (user_id) REFERENCES users (id) ON DELETE CASCADE,
            CONSTRAINT fk_ja_resume FOREIGN KEY (resume_id) REFERENCES resumes (id) ON DELETE CASCADE,
            CONSTRAINT fk_ja_offer FOREIGN KEY (job_offer_id) REFERENCES job_offers (id) ON DELETE CASCADE
        ) DEFAULT CHARACTER SET utf8mb4 COLLATE `utf8mb4_unicode_ci` ENGINE = InnoDB');

        $this->addSql('CREATE TABLE ai_requests (
            id BINARY(16) NOT NULL,
            user_id BINARY(16) NOT NULL,
            resume_id BINARY(16) DEFAULT NULL,
            request_type VARCHAR(60) NOT NULL,
            provider_name VARCHAR(40) NOT NULL,
            model_name VARCHAR(80) NOT NULL,
            status VARCHAR(30) NOT NULL,
            tokens_in INT NOT NULL,
            tokens_out INT NOT NULL,
            created_at DATETIME NOT NULL,
            INDEX idx_ai_req_user_created (user_id, created_at),
            PRIMARY KEY(id),
            CONSTRAINT fk_air_user FOREIGN KEY (user_id) REFERENCES users (id) ON DELETE CASCADE,
            CONSTRAINT fk_air_resume FOREIGN KEY (resume_id) REFERENCES resumes (id) ON DELETE SET NULL
        ) DEFAULT CHARACTER SET utf8mb4 COLLATE `utf8mb4_unicode_ci` ENGINE = InnoDB');

        $this->addSql('CREATE TABLE ai_proposals (
            id BINARY(16) NOT NULL,
            ai_request_id BINARY(16) NOT NULL,
            resume_id BINARY(16) NOT NULL,
            target_section VARCHAR(50) NOT NULL,
            target_entity_id BINARY(16) DEFAULT NULL,
            original_content LONGTEXT NOT NULL,
            proposed_content LONGTEXT NOT NULL,
            rationale VARCHAR(255) NOT NULL,
            user_modified_content LONGTEXT DEFAULT NULL,
            status VARCHAR(20) NOT NULL,
            resolved_at DATETIME DEFAULT NULL,
            created_at DATETIME NOT NULL,
            INDEX idx_proposal_resume_status (resume_id, status),
            PRIMARY KEY(id),
            CONSTRAINT fk_aip_req FOREIGN KEY (ai_request_id) REFERENCES ai_requests (id) ON DELETE CASCADE,
            CONSTRAINT fk_aip_resume FOREIGN KEY (resume_id) REFERENCES resumes (id) ON DELETE CASCADE
        ) DEFAULT CHARACTER SET utf8mb4 COLLATE `utf8mb4_unicode_ci` ENGINE = InnoDB');

        $this->addSql('CREATE TABLE companies (
            id BINARY(16) NOT NULL,
            user_id BINARY(16) NOT NULL,
            name VARCHAR(140) NOT NULL,
            website VARCHAR(255) DEFAULT NULL,
            industry VARCHAR(100) DEFAULT NULL,
            notes LONGTEXT NOT NULL,
            created_at DATETIME NOT NULL,
            UNIQUE INDEX uniq_company_user_name (user_id, name),
            PRIMARY KEY(id),
            CONSTRAINT fk_comp_user FOREIGN KEY (user_id) REFERENCES users (id) ON DELETE CASCADE
        ) DEFAULT CHARACTER SET utf8mb4 COLLATE `utf8mb4_unicode_ci` ENGINE = InnoDB');

        $this->addSql('CREATE TABLE applications (
            id BINARY(16) NOT NULL,
            user_id BINARY(16) NOT NULL,
            company_id BINARY(16) NOT NULL,
            resume_id BINARY(16) DEFAULT NULL,
            job_offer_id BINARY(16) DEFAULT NULL,
            job_title VARCHAR(160) NOT NULL,
            status VARCHAR(30) NOT NULL,
            applied_at DATE DEFAULT NULL,
            interview_at DATETIME DEFAULT NULL,
            notes LONGTEXT NOT NULL,
            history_json JSON NOT NULL,
            created_at DATETIME NOT NULL,
            updated_at DATETIME NOT NULL,
            INDEX idx_app_user_status (user_id, status, applied_at),
            PRIMARY KEY(id),
            CONSTRAINT fk_app_user FOREIGN KEY (user_id) REFERENCES users (id) ON DELETE CASCADE,
            CONSTRAINT fk_app_company FOREIGN KEY (company_id) REFERENCES companies (id) ON DELETE CASCADE,
            CONSTRAINT fk_app_resume FOREIGN KEY (resume_id) REFERENCES resumes (id) ON DELETE SET NULL,
            CONSTRAINT fk_app_offer FOREIGN KEY (job_offer_id) REFERENCES job_offers (id) ON DELETE SET NULL
        ) DEFAULT CHARACTER SET utf8mb4 COLLATE `utf8mb4_unicode_ci` ENGINE = InnoDB');

        $this->addSql('CREATE TABLE cover_letters (
            id BINARY(16) NOT NULL,
            user_id BINARY(16) NOT NULL,
            resume_id BINARY(16) DEFAULT NULL,
            job_offer_id BINARY(16) DEFAULT NULL,
            application_id BINARY(16) DEFAULT NULL,
            title VARCHAR(160) NOT NULL,
            content LONGTEXT NOT NULL,
            tone VARCHAR(40) NOT NULL,
            created_at DATETIME NOT NULL,
            updated_at DATETIME NOT NULL,
            INDEX idx_cover_letter_user (user_id, updated_at),
            PRIMARY KEY(id),
            CONSTRAINT fk_cl_user FOREIGN KEY (user_id) REFERENCES users (id) ON DELETE CASCADE,
            CONSTRAINT fk_cl_resume FOREIGN KEY (resume_id) REFERENCES resumes (id) ON DELETE SET NULL,
            CONSTRAINT fk_cl_offer FOREIGN KEY (job_offer_id) REFERENCES job_offers (id) ON DELETE SET NULL,
            CONSTRAINT fk_cl_app FOREIGN KEY (application_id) REFERENCES applications (id) ON DELETE SET NULL
        ) DEFAULT CHARACTER SET utf8mb4 COLLATE `utf8mb4_unicode_ci` ENGINE = InnoDB');

        $this->addSql('CREATE TABLE plans (
            id BINARY(16) NOT NULL,
            code VARCHAR(20) NOT NULL,
            name VARCHAR(80) NOT NULL,
            price_monthly_cents INT NOT NULL,
            price_yearly_cents INT NOT NULL,
            currency VARCHAR(3) NOT NULL,
            stripe_price_id_monthly VARCHAR(120) DEFAULT NULL,
            stripe_price_id_yearly VARCHAR(120) DEFAULT NULL,
            quotas_json JSON NOT NULL,
            features_json JSON NOT NULL,
            is_active TINYINT(1) NOT NULL,
            UNIQUE INDEX uniq_plan_code (code),
            PRIMARY KEY(id)
        ) DEFAULT CHARACTER SET utf8mb4 COLLATE `utf8mb4_unicode_ci` ENGINE = InnoDB');

        $this->addSql('CREATE TABLE subscriptions (
            id BINARY(16) NOT NULL,
            user_id BINARY(16) NOT NULL,
            plan_id BINARY(16) NOT NULL,
            stripe_customer_id VARCHAR(120) DEFAULT NULL,
            stripe_subscription_id VARCHAR(120) DEFAULT NULL,
            billing_interval VARCHAR(16) NOT NULL,
            status VARCHAR(24) NOT NULL,
            starts_at DATETIME NOT NULL,
            ends_at DATETIME DEFAULT NULL,
            grace_period_ends_at DATETIME DEFAULT NULL,
            cancel_at_period_end TINYINT(1) NOT NULL,
            updated_at DATETIME NOT NULL,
            INDEX idx_sub_user_status (user_id, status),
            INDEX idx_sub_stripe_id (stripe_subscription_id),
            PRIMARY KEY(id),
            CONSTRAINT fk_sub_user FOREIGN KEY (user_id) REFERENCES users (id) ON DELETE CASCADE,
            CONSTRAINT fk_sub_plan FOREIGN KEY (plan_id) REFERENCES plans (id)
        ) DEFAULT CHARACTER SET utf8mb4 COLLATE `utf8mb4_unicode_ci` ENGINE = InnoDB');

        $this->addSql('CREATE TABLE payments (
            id BINARY(16) NOT NULL,
            user_id BINARY(16) DEFAULT NULL,
            subscription_id BINARY(16) DEFAULT NULL,
            stripe_payment_intent_id VARCHAR(120) NOT NULL,
            stripe_session_id VARCHAR(160) DEFAULT NULL,
            amount_cents INT NOT NULL,
            currency VARCHAR(3) NOT NULL,
            status VARCHAR(24) NOT NULL,
            paid_at DATETIME NOT NULL,
            UNIQUE INDEX uniq_payment_intent (stripe_payment_intent_id),
            INDEX idx_payment_user_paid (user_id, paid_at),
            PRIMARY KEY(id),
            CONSTRAINT fk_pay_user FOREIGN KEY (user_id) REFERENCES users (id) ON DELETE SET NULL,
            CONSTRAINT fk_pay_sub FOREIGN KEY (subscription_id) REFERENCES subscriptions (id) ON DELETE SET NULL
        ) DEFAULT CHARACTER SET utf8mb4 COLLATE `utf8mb4_unicode_ci` ENGINE = InnoDB');

        $this->addSql('CREATE TABLE stripe_events (
            id BINARY(16) NOT NULL,
            stripe_event_id VARCHAR(120) NOT NULL,
            event_type VARCHAR(100) NOT NULL,
            stripe_created_at INT NOT NULL,
            status VARCHAR(24) NOT NULL,
            processed_at DATETIME NOT NULL,
            UNIQUE INDEX uniq_stripe_event_id (stripe_event_id),
            PRIMARY KEY(id)
        ) DEFAULT CHARACTER SET utf8mb4 COLLATE `utf8mb4_unicode_ci` ENGINE = InnoDB');

        $this->addSql('CREATE TABLE usage_quotas (
            id BINARY(16) NOT NULL,
            user_id BINARY(16) NOT NULL,
            metric VARCHAR(40) NOT NULL,
            period_key VARCHAR(20) NOT NULL,
            used_count INT NOT NULL,
            updated_at DATETIME NOT NULL,
            UNIQUE INDEX uniq_user_metric_period (user_id, metric, period_key),
            PRIMARY KEY(id),
            CONSTRAINT fk_uq_user FOREIGN KEY (user_id) REFERENCES users (id) ON DELETE CASCADE
        ) DEFAULT CHARACTER SET utf8mb4 COLLATE `utf8mb4_unicode_ci` ENGINE = InnoDB');
    }

    public function down(Schema $schema): void
    {
        $tables = [
            'usage_quotas', 'stripe_events', 'payments', 'subscriptions', 'plans',
            'cover_letters', 'applications', 'companies', 'ai_proposals', 'ai_requests',
            'job_analyses', 'keywords', 'job_offers', 'projects', 'languages',
            'certifications', 'skills', 'educations', 'experiences', 'personal_information',
            'resume_sections', 'resume_versions', 'resumes', 'resume_templates',
            'uploaded_files', 'refresh_tokens', 'user_profiles', 'user_roles',
            'users', 'role_permissions', 'roles', 'permissions', 'audit_logs',
        ];

        foreach ($tables as $table) {
            $this->addSql(sprintf('DROP TABLE IF EXISTS %s', $table));
        }
    }
}
