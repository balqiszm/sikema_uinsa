<?php

use App\Libraries\PemeriksaWorkflow;
use CodeIgniter\Test\CIUnitTestCase;

/**
 * @internal
 */
final class PemeriksaWorkflowTest extends CIUnitTestCase
{
    public function testProposalRoutingMatchesOrganizationType(): void
    {
        $this->assertSame([2, 3], PemeriksaWorkflow::proposalReviewerRoles('HIMA'));
        $this->assertSame([3], PemeriksaWorkflow::proposalReviewerRoles('UKM Fakultas'));
        $this->assertSame([4], PemeriksaWorkflow::proposalReviewerRoles('DEMA Universitas'));
        $this->assertSame([], PemeriksaWorkflow::proposalReviewerRoles('Unknown'));
    }

    public function testProposalAssignmentRequiresCurrentStageAndActiveStatus(): void
    {
        $this->assertTrue(PemeriksaWorkflow::isAssignedProposal(2, 'HIMA', 'Prodi', 'Diajukan'));
        $this->assertFalse(PemeriksaWorkflow::isAssignedProposal(3, 'HIMA', 'Prodi', 'Diajukan'));
        $this->assertTrue(PemeriksaWorkflow::isAssignedProposal(3, 'HIMA', 'Fakultas/Akademik', 'Diproses'));
        $this->assertFalse(PemeriksaWorkflow::isAssignedProposal(3, 'HIMA', 'Fakultas/Akademik', 'Perlu Revisi'));
    }

    public function testProdiApprovalForHimaForwardsToFaculty(): void
    {
        $this->assertSame(
            [
                'status'   => 'Diproses',
                'stage'    => 'Fakultas/Akademik',
                'nextRole' => 3,
                'final'    => false,
            ],
            PemeriksaWorkflow::afterProposalApproval(2, 'HIMA')
        );
    }

    public function testFacultyAndUniversityFundingReviewersAreSelected(): void
    {
        $this->assertSame(3, PemeriksaWorkflow::fundReviewerRole('HIMA'));
        $this->assertSame(3, PemeriksaWorkflow::fundReviewerRole('UKM Fakultas'));
        $this->assertSame(4, PemeriksaWorkflow::fundReviewerRole('UKM Universitas'));
        $this->assertNull(PemeriksaWorkflow::fundReviewerRole('Unknown'));
    }

    public function testLpjReviewerMatchesOrganizationType(): void
    {
        $this->assertSame(2, PemeriksaWorkflow::lpjReviewerRole('HIMA'));
        $this->assertSame(3, PemeriksaWorkflow::lpjReviewerRole('DEMA Fakultas'));
        $this->assertSame(4, PemeriksaWorkflow::lpjReviewerRole('UKM Universitas'));
        $this->assertNull(PemeriksaWorkflow::lpjReviewerRole('Unknown'));
    }

    public function testProposalSkIssuerMatchesFinalReviewerRole(): void
    {
        $this->assertSame(3, PemeriksaWorkflow::proposalSkIssuerRole('HIMA'));
        $this->assertSame(3, PemeriksaWorkflow::proposalSkIssuerRole('UKM Fakultas'));
        $this->assertSame(3, PemeriksaWorkflow::proposalSkIssuerRole('DEMA Fakultas'));
        $this->assertSame(4, PemeriksaWorkflow::proposalSkIssuerRole('UKM Universitas'));
        $this->assertSame(4, PemeriksaWorkflow::proposalSkIssuerRole('DEMA Universitas'));
        $this->assertNull(PemeriksaWorkflow::proposalSkIssuerRole('Unknown'));
        $this->assertContains('HIMA', PemeriksaWorkflow::VALID_ORG_TYPES);
        $this->assertCount(5, PemeriksaWorkflow::VALID_ORG_TYPES);
    }
}
