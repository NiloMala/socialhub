<?php

namespace App\Modules\Tenancy\Enums;

/** Papéis dentro da organização. Superadministrador é users.is_platform_admin. */
enum Role: string
{
    case Owner = 'owner';
    case Admin = 'admin';
    case MarketingManager = 'marketing_manager';
    case SocialMedia = 'social_media';
    case Designer = 'designer';
    case Editor = 'editor';
    case Analyst = 'analyst';
    case Approver = 'approver';
    case Creator = 'creator';
    case Client = 'client';
    case AiAgent = 'ai_agent';

    public function label(): string
    {
        return match ($this) {
            self::Owner => 'Proprietário',
            self::Admin => 'Administrador',
            self::MarketingManager => 'Gestor de marketing',
            self::SocialMedia => 'Social media',
            self::Designer => 'Designer',
            self::Editor => 'Editor',
            self::Analyst => 'Analista',
            self::Approver => 'Aprovador',
            self::Creator => 'Creator',
            self::Client => 'Cliente',
            self::AiAgent => 'Agente de IA',
        };
    }

    /** @return list<Permission> */
    public function permissions(): array
    {
        $read = [
            Permission::OrganizationView, Permission::WorkspacesView, Permission::BrandsView,
            Permission::AccountsView, Permission::MediaView, Permission::PostsView,
        ];

        return match ($this) {
            self::Owner => Permission::cases(),
            self::Admin => array_values(array_filter(
                Permission::cases(),
                fn (Permission $p) => $p !== Permission::BillingManage,
            )),
            self::MarketingManager => [
                ...$read, Permission::MembersView, Permission::WorkspacesManage, Permission::BrandsManage,
                Permission::AccountsManage, Permission::MediaManage, Permission::PostsCreate,
                Permission::PostsApprove, Permission::PostsSchedule, Permission::PostsPublish, Permission::AnalyticsView,
                Permission::CampaignsView, Permission::CampaignsManage,
                Permission::AutomationsManage,
            ],
            self::SocialMedia => [
                ...$read, Permission::MediaManage, Permission::PostsCreate,
                Permission::PostsSchedule, Permission::PostsPublish, Permission::AnalyticsView, Permission::CampaignsView,
            ],
            self::Designer, self::Editor => [...$read, Permission::MediaManage, Permission::PostsCreate],
            self::Analyst => [...$read, Permission::AnalyticsView, Permission::CampaignsView],
            self::Approver => [...$read, Permission::PostsApprove],
            // Creator e cliente não veem a operação inteira: o acesso deles
            // será por recurso atribuído (portal do creator e aprovação).
            self::Creator => [Permission::OrganizationView],
            self::Client => [
                Permission::OrganizationView, Permission::WorkspacesView, Permission::BrandsView,
                Permission::PostsView, Permission::PostsApprove, Permission::AnalyticsView,
            ],
            // Agentes não aprovam nem publicam por padrão.
            self::AiAgent => [...$read, Permission::PostsCreate, Permission::AnalyticsView],
        };
    }

    public function can(Permission $permission): bool
    {
        return in_array($permission, $this->permissions(), true);
    }
}
