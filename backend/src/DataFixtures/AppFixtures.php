<?php

declare(strict_types=1);

namespace App\DataFixtures;

use App\Modules\Billing\Domain\Entity\Plan;
use App\Modules\Billing\Domain\Entity\Subscription;
use App\Modules\Billing\Domain\Enum\SubscriptionStatus;
use App\Modules\Identity\Domain\Entity\Permission;
use App\Modules\Identity\Domain\Entity\Role;
use App\Modules\Identity\Domain\Entity\User;
use App\Modules\Identity\Domain\Entity\UserProfile;
use App\Modules\JobAnalysis\Domain\Entity\Keyword;
use App\Modules\Resume\Domain\Entity\Education;
use App\Modules\Resume\Domain\Entity\Experience;
use App\Modules\Resume\Domain\Entity\Language;
use App\Modules\Resume\Domain\Entity\PersonalInformation;
use App\Modules\Resume\Domain\Entity\Resume;
use App\Modules\Resume\Domain\Entity\ResumeSection;
use App\Modules\Resume\Domain\Entity\Skill;
use App\Modules\Resume\Domain\Enum\SectionType;
use App\Modules\Shared\Domain\Enum\PlanTier;
use App\Modules\Template\Domain\Entity\ResumeTemplate;
use Doctrine\Bundle\FixturesBundle\Fixture;
use Doctrine\Persistence\ObjectManager;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;

final class AppFixtures extends Fixture
{
    public function __construct(
        private readonly UserPasswordHasherInterface $passwordHasher,
    ) {
    }

    public function load(ObjectManager $manager): void
    {
        // 1. Permissions & Roles
        $permDefinitions = [
            'admin.users.read' => 'Consulter la liste des utilisateurs',
            'admin.users.suspend' => 'Suspendre ou réactiver un compte utilisateur',
            'admin.billing.read' => 'Consulter les abonnements et paiements',
            'admin.plans.manage' => 'Configurer les plans et quotas',
            'admin.templates.manage' => 'Gérer le catalogue de modèles de CV',
            'admin.keywords.manage' => 'Gérer le référentiel de mots-clés ATS',
            'admin.audit.read' => 'Consulter les journaux d\'audit',
        ];

        $permissions = [];
        foreach ($permDefinitions as $code => $desc) {
            $perm = new Permission($code, $desc);
            $manager->persist($perm);
            $permissions[$code] = $perm;
        }

        $roleUser = new Role('ROLE_USER', 'Utilisateur standard');
        $roleAdmin = new Role('ROLE_ADMIN', 'Administrateur');
        foreach (['admin.users.read', 'admin.users.suspend', 'admin.billing.read', 'admin.templates.manage', 'admin.keywords.manage', 'admin.audit.read'] as $code) {
            $roleAdmin->addPermission($permissions[$code]);
        }
        $roleSuperAdmin = new Role('ROLE_SUPER_ADMIN', 'Super Administrateur');
        foreach ($permissions as $perm) {
            $roleSuperAdmin->addPermission($perm);
        }

        $manager->persist($roleUser);
        $manager->persist($roleAdmin);
        $manager->persist($roleSuperAdmin);

        // 2. Centralized Plans & Quotas
        $freePlan = new Plan(
            PlanTier::FREE,
            'Gratuit',
            0,
            0,
            [
                'RESUMES' => 2,
                'EXPORTS' => 5,
                'ANALYSES' => 3,
                'AI_REQUESTS' => 3,
                'COVER_LETTERS' => 0,
            ],
            [
                'all_templates' => false,
                'ai_assistant' => false,
                'application_tracking' => false,
                'cover_letters' => false,
                'ats_simulator' => false,
            ]
        );

        $proPlan = new Plan(
            PlanTier::PRO,
            'Pro',
            1490,
            14900,
            [
                'RESUMES' => 15,
                'EXPORTS' => 50,
                'ANALYSES' => 30,
                'AI_REQUESTS' => 40,
                'COVER_LETTERS' => 0,
            ],
            [
                'all_templates' => true,
                'ai_assistant' => true,
                'application_tracking' => false,
                'cover_letters' => false,
                'ats_simulator' => false,
            ],
            'price_pro_monthly_placeholder',
            'price_pro_yearly_placeholder',
        );

        $premiumPlan = new Plan(
            PlanTier::PREMIUM,
            'Premium',
            2990,
            29900,
            [
                'RESUMES' => 100,
                'EXPORTS' => 300,
                'ANALYSES' => 200,
                'AI_REQUESTS' => 250,
                'COVER_LETTERS' => 100,
            ],
            [
                'all_templates' => true,
                'ai_assistant' => true,
                'application_tracking' => true,
                'cover_letters' => true,
                'ats_simulator' => true,
            ],
            'price_premium_monthly_placeholder',
            'price_premium_yearly_placeholder',
        );

        $manager->persist($freePlan);
        $manager->persist($proPlan);
        $manager->persist($premiumPlan);

        // 3. Resume Templates (3 Free, 2 Pro, 1 Premium) - Strictly single-column ATS compliant
        $templatesData = [
            ['ats-classic-serif', 'Classique Structuré', 'Mise en page sobre à une colonne, idéale pour la finance, le juridique et le conseil.', PlanTier::FREE],
            ['ats-modern-clean', 'Moderne Épuré', 'Hiérarchie typographique nette optimisée pour la lecture automatique et les recruteurs tech.', PlanTier::FREE],
            ['ats-compact-pro', 'Compact Essentiel', 'Densité équilibrée permettant de condenser 5 à 10 ans d\'expérience sur 1 à 2 pages.', PlanTier::FREE],
            ['ats-executive-line', 'Exécutif Direction', 'Lignes de séparation sobres et mise en valeur des réalisations chiffrées.', PlanTier::PRO],
            ['ats-engineering-focus', 'Ingénierie & Produit', 'Structure orientée compétences techniques, projets et certifications.', PlanTier::PRO],
            ['ats-consultant-elite', 'Consultant Stratégie', 'Présentation analytique haut de gamme avec contrôle avancé des marges et espacements.', PlanTier::PREMIUM],
        ];

        $templates = [];
        foreach ($templatesData as [$code, $name, $desc, $tier]) {
            $tpl = new ResumeTemplate(
                $code,
                $name,
                $desc,
                $tier,
                ['columns' => 1, 'marginMm' => 18, 'headerAlignment' => 'left'],
                ['#0F172A', '#1E3A8A', '#1F2937', '#065F46'],
                ['Calibri', 'Arial']
            );
            $manager->persist($tpl);
            $templates[$code] = $tpl;
        }

        // 4. Keywords Taxonomy
        $keywordsData = [
            ['PHP', 'HARD_SKILL', ['php 8', 'php8', 'php 8.3']],
            ['Symfony', 'HARD_SKILL', ['symfony 7', 'symfony framework']],
            ['API Platform', 'HARD_SKILL', ['api-platform']],
            ['React', 'HARD_SKILL', ['reactjs', 'react.js', 'react 19']],
            ['TypeScript', 'HARD_SKILL', ['ts']],
            ['MySQL', 'HARD_SKILL', ['mysql 8', 'sql']],
            ['Redis', 'HARD_SKILL', ['redis cache']],
            ['Docker', 'TOOL', ['docker compose', 'dockerfile', 'conteneurisation']],
            ['CI/CD', 'TOOL', ['github actions', 'gitlab ci', 'pipeline']],
            ['Sécurité OWASP', 'HARD_SKILL', ['owasp', 'owasp top 10', 'asvs', 'cybersécurité']],
            ['Architecture Clean', 'HARD_SKILL', ['clean architecture', 'solid', 'ddd']],
            ['Tests automatisés', 'HARD_SKILL', ['phpunit', 'vitest', 'playwright', 'tdd']],
            ['Gestion de projet Agile', 'SOFT_SKILL', ['scrum', 'agile', 'kanban']],
            ['Communication technique', 'SOFT_SKILL', ['vulgarisation', 'leadership technique']],
            ['AWS Certified Solutions Architect', 'CERTIFICATION', ['aws solutions architect']],
        ];

        foreach ($keywordsData as [$canonical, $cat, $aliases]) {
            $manager->persist(new Keyword($canonical, $cat, $aliases));
        }

        // 5. Dev Accounts (Fixtures only)
        $demoUser = new User('candidat@profilats.local');
        $demoUser->setPasswordHash($this->passwordHasher->hashPassword($demoUser, 'DemoPass!2026#Secure'));
        $demoUser->activate();
        $demoUser->addRole($roleUser);
        $demoProfile = new UserProfile($demoUser, 'Camille', 'Laurent', 'fr', true);
        $demoUser->setProfile($demoProfile);
        $manager->persist($demoUser);
        $manager->persist(new Subscription($demoUser, $premiumPlan, SubscriptionStatus::ACTIVE));

        $adminUser = new User('admin@profilats.local');
        $adminUser->setPasswordHash($this->passwordHasher->hashPassword($adminUser, 'AdminPass!2026#Secure'));
        $adminUser->activate();
        $adminUser->addRole($roleSuperAdmin);
        $adminProfile = new UserProfile($adminUser, 'Admin', 'ProfilATS', 'fr', false);
        $adminUser->setProfile($adminProfile);
        $manager->persist($adminUser);
        $manager->persist(new Subscription($adminUser, $premiumPlan, SubscriptionStatus::ACTIVE));

        // 6. Sample Resume for demo user
        $resume = new Resume($demoUser, $templates['ats-modern-clean'], 'CV Développeuse Backend Symfony', 'fr');
        $resume->setTargetRole('Lead Développeuse PHP / Symfony');
        $pi = new PersonalInformation($resume);
        $pi->update(
            'Camille Laurent',
            'Développeuse Senior PHP / Symfony & React',
            'camille.laurent@exemple.fr',
            '+33 6 12 34 56 78',
            'Lyon',
            'France',
            'https://linkedin.com/in/camille-laurent-dev',
            null,
            'Ingénieure logiciel avec 6 ans d\'expérience en conception d\'API REST sécurisées sous Symfony, Doctrine et React TypeScript.'
        );
        $resume->setPersonalInformation($pi);

        $order = [
            SectionType::SUMMARY,
            SectionType::EXPERIENCE,
            SectionType::SKILL,
            SectionType::EDUCATION,
            SectionType::LANGUAGE,
        ];
        foreach ($order as $pos => $type) {
            $resume->addSection(new ResumeSection($resume, $type, $type->standardAtsHeading('fr'), $pos));
        }

        $resume->addExperience(new Experience(
            $resume,
            'Développeuse Senior Symfony',
            'HexaCloud SaaS',
            new \DateTimeImmutable('2022-03-01'),
            null,
            true,
            'Lyon, France',
            'Conception et maintenance d\'une plateforme B2B traitant 120 000 requêtes quotidiennes.',
            ['Réduction de 38 % du temps de réponse API via indexation MySQL et cache Redis', 'Mise en place de tests PHPUnit et PHPStan niveau 8 sur la CI GitHub Actions'],
            0
        ));

        $resume->addEducation(new Education(
            $resume,
            'Master Ingénierie Logicielle',
            'Université Claude Bernard Lyon 1',
            new \DateTimeImmutable('2017-09-01'),
            new \DateTimeImmutable('2019-06-30'),
            false,
            'Systèmes distribués et sécurité',
            '',
            0
        ));

        foreach (['PHP 8.3', 'Symfony 7', 'API Platform', 'MySQL', 'Redis', 'Docker', 'React', 'TypeScript'] as $idx => $skillName) {
            $resume->addSkill(new Skill($resume, $skillName, 'Technique', 'Avancé', $idx));
        }

        $resume->addLanguage(new Language($resume, 'Français', 'Langue maternelle', 0));
        $resume->addLanguage(new Language($resume, 'Anglais', 'C1 - Courant professionnel', 1));

        $manager->persist($resume);
        $manager->flush();
    }
}
