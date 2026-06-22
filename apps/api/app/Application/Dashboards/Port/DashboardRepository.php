<?php

namespace App\Application\Dashboards\Port;

use App\Application\Dashboards\Dto\CreateDashboardInputDto;
use App\Application\Dashboards\Dto\CreateWidgetInputDto;
use App\Application\Dashboards\Dto\UpdateDashboardInputDto;
use App\Application\Dashboards\Dto\UpdateWidgetInputDto;
use App\Application\Dashboards\Dto\UpsertDashboardMemberInputDto;
use App\Domain\Dashboards\Entity\DashboardEntity;
use App\Domain\Dashboards\Entity\DashboardMemberEntity;
use App\Domain\Dashboards\Entity\DashboardOverviewEntity;
use App\Domain\Dashboards\Entity\WidgetEntity;
use App\Domain\Dashboards\Entity\WidgetResultEntity;
use App\Domain\Dashboards\ValueObject\DashboardMemberUserUuid;
use App\Domain\Dashboards\ValueObject\DashboardShareToken;
use App\Domain\Dashboards\ValueObject\DashboardUserId;
use App\Domain\Dashboards\ValueObject\DashboardUuid;
use App\Domain\Dashboards\ValueObject\WidgetUuid;

interface DashboardRepository
{
    /**
     * @return list<DashboardOverviewEntity>
     */
    public function listDashboards(DashboardUserId $userId): array;

    public function createDashboard(DashboardUserId $userId, CreateDashboardInputDto $input): DashboardEntity;

    public function getDashboard(DashboardUserId $userId, DashboardUuid $dashboardUuid): DashboardEntity;

    public function updateDashboard(DashboardUserId $userId, DashboardUuid $dashboardUuid, UpdateDashboardInputDto $input): DashboardEntity;

    public function deleteDashboard(DashboardUserId $userId, DashboardUuid $dashboardUuid): void;

    /**
     * @return list<DashboardMemberEntity>
     */
    public function listMembers(DashboardUserId $userId, DashboardUuid $dashboardUuid): array;

    public function upsertMember(DashboardUserId $userId, DashboardUuid $dashboardUuid, UpsertDashboardMemberInputDto $input): DashboardMemberEntity;

    public function deleteMember(DashboardUserId $userId, DashboardUuid $dashboardUuid, DashboardMemberUserUuid $memberUserUuid): void;

    /**
     * @return list<WidgetEntity>
     */
    public function listWidgets(DashboardUserId $userId, DashboardUuid $dashboardUuid): array;

    public function createWidget(DashboardUserId $userId, DashboardUuid $dashboardUuid, CreateWidgetInputDto $input): WidgetEntity;

    public function updateWidget(DashboardUserId $userId, DashboardUuid $dashboardUuid, WidgetUuid $widgetUuid, UpdateWidgetInputDto $input): WidgetEntity;

    public function deleteWidget(DashboardUserId $userId, DashboardUuid $dashboardUuid, WidgetUuid $widgetUuid): void;

    /**
     * dashboard の各 widget を owner 権限でライブ集計した結果を返す。
     *
     * @return list<WidgetResultEntity>
     */
    public function computeDashboard(DashboardUserId $userId, DashboardUuid $dashboardUuid): array;

    /**
     * share_token と公開 visibility で dashboard を解決する（未認証アクセス用）。
     */
    public function getPublicDashboard(DashboardShareToken $shareToken): DashboardEntity;

    /**
     * 公開 dashboard の widget を owner 権限でライブ集計した結果を返す（未認証アクセス用）。
     *
     * @return list<WidgetResultEntity>
     */
    public function computePublicDashboard(DashboardShareToken $shareToken): array;
}
