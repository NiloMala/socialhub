<?php

namespace App\Modules\Tenancy\Enums;

enum Permission: string
{
    case OrganizationView = 'organization.view';
    case OrganizationUpdate = 'organization.update';
    case MembersView = 'members.view';
    case MembersManage = 'members.manage';
    case WorkspacesView = 'workspaces.view';
    case WorkspacesManage = 'workspaces.manage';
    case BrandsView = 'brands.view';
    case BrandsManage = 'brands.manage';
    case AccountsView = 'accounts.view';
    case AccountsManage = 'accounts.manage';
    case MediaView = 'media.view';
    case MediaManage = 'media.manage';
    case PostsView = 'posts.view';
    case PostsCreate = 'posts.create';
    case PostsApprove = 'posts.approve';
    case PostsSchedule = 'posts.schedule';
    case PostsPublish = 'posts.publish';
    case CampaignsView = 'campaigns.view';
    case CampaignsManage = 'campaigns.manage';
    case AutomationsManage = 'automations.manage';
    case AnalyticsView = 'analytics.view';
    case BillingManage = 'billing.manage';
    case DevelopersManage = 'developers.manage';
    case AuditView = 'audit.view';
}
