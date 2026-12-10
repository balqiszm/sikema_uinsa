<?php

namespace App\Libraries;

final class PemeriksaWorkflow
{
    public const VALID_ORG_TYPES = [
        'HIMA',
        'UKM Fakultas',
        'DEMA Fakultas',
        'UKM Universitas',
        'DEMA Universitas',
    ];

    /**
     * @return list<int>
     */
    public static function proposalReviewerRoles(string $organizationType): array
    {
        return match ($organizationType) {
            'HIMA' => [2, 3],
            'UKM Fakultas', 'DEMA Fakultas' => [3],
            'UKM Universitas', 'DEMA Universitas' => [4],
            default => [],
        };
    }

    public static function stageForRole(int $roleId): ?string
    {
        return match ($roleId) {
            2 => 'Prodi',
            3 => 'Fakultas/Akademik',
            4 => 'Wakil Rektor',
            default => null,
        };
    }

    public static function canViewProposal(int $roleId, string $organizationType): bool
    {
        return in_array($roleId, self::proposalReviewerRoles($organizationType), true);
    }

    public static function isAssignedProposal(
        int $roleId,
        string $organizationType,
        string $stage,
        string $status
    ): bool {
        if (!self::canViewProposal($roleId, $organizationType)
            || !in_array($status, ['Diajukan', 'Diproses'], true)
        ) {
            return false;
        }

        if ($roleId === 3 && $organizationType === 'HIMA') {
            return in_array($stage, ['Fakultas/Akademik', 'Fakultas', 'Pemeriksa 2'], true);
        }

        return $stage === self::stageForRole($roleId);
    }

    /**
     * @return array{status: string, stage: string, nextRole: ?int, final: bool}
     */
    public static function afterProposalApproval(int $roleId, string $organizationType): array
    {
        if ($roleId === 2 && $organizationType === 'HIMA') {
            return [
                'status'   => 'Diproses',
                'stage'    => 'Fakultas/Akademik',
                'nextRole' => 3,
                'final'    => false,
            ];
        }

        return [
            'status'   => 'Disetujui',
            'stage'    => 'Disetujui',
            'nextRole' => null,
            'final'    => true,
        ];
    }

    public static function fundReviewerRole(string $organizationType): ?int
    {
        return match ($organizationType) {
            'HIMA', 'UKM Fakultas', 'DEMA Fakultas' => 3,
            'UKM Universitas', 'DEMA Universitas' => 4,
            default => null,
        };
    }

    public static function lpjReviewerRole(string $organizationType): ?int
    {
        return match ($organizationType) {
            'HIMA' => 2,
            'UKM Fakultas', 'DEMA Fakultas' => 3,
            'UKM Universitas', 'DEMA Universitas' => 4,
            default => null,
        };
    }

    /**
     * @return array{status: string, lpjStatus: string, stage: string, nextRole: ?int, final: bool}
     */
    public static function afterLpjApproval(int $roleId, string $organizationType): array
    {
        if ($roleId === 2 && $organizationType === 'HIMA') {
            return [
                'status'    => 'Disetujui',
                'lpjStatus' => 'Diproses',
                'stage'     => 'Fakultas/Akademik',
                'nextRole'  => 3,
                'final'     => false,
            ];
        }

        return [
            'status'    => 'Selesai',
            'lpjStatus' => 'Disetujui',
            'stage'     => 'Selesai',
            'nextRole'  => null,
            'final'     => true,
        ];
    }

    public static function proposalSkIssuerRole(string $organizationType): ?int
    {
        return match ($organizationType) {
            'HIMA', 'UKM Fakultas', 'DEMA Fakultas' => 3,
            'UKM Universitas', 'DEMA Universitas' => 4,
            default => null,
        };
    }
}
