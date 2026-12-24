<?php

namespace Tests\Unit;

use App\Models\Board;
use App\Models\Workspace;
use Tests\TestCase;

class PlaninSharedEnumsTest extends TestCase
{
    public function test_workspace_role_khop_voi_migration_va_co_nhan_tieng_viet(): void
    {
        $this->assertSame(['admin', 'member', 'viewer'], Workspace::ROLES);
        $this->assertSame('Người xem', Workspace::roleLabel('viewer'));
        $this->assertSame(Workspace::ROLES, array_keys(Workspace::roleOptions()));
    }

    public function test_workspace_role_ma_tran_quyen(): void
    {
        $this->assertFalse(Workspace::canEditRole('viewer'));
        $this->assertFalse(Workspace::canManageRole('viewer'));

        $this->assertTrue(Workspace::canEditRole('member'));
        $this->assertFalse(Workspace::canManageRole('member'));

        $this->assertTrue(Workspace::canEditRole('admin'));
        $this->assertTrue(Workspace::canManageRole('admin'));
    }

    public function test_visibility_khop_voi_migration(): void
    {
        $this->assertSame(['private', 'public'], Workspace::VISIBILITIES);
        $this->assertSame(['private', 'workspace', 'public'], Board::VISIBILITIES);
        $this->assertSame('Công khai', Board::visibilityOptions()['public']);
    }

    public function test_board_background_chi_nhan_preset_hoac_ma_mau_hex(): void
    {
        $this->assertTrue(Board::isValidBackground(Board::defaultBackground()));
        $this->assertTrue(Board::isValidBackground('#0079BF'));
        $this->assertTrue(Board::isValidBackground('#abc'));

        $this->assertFalse(Board::isValidBackground(null));
        $this->assertFalse(Board::isValidBackground('red'));
        $this->assertFalse(Board::isValidBackground('#12345'));
        $this->assertFalse(Board::isValidBackground('red; background-image: url(//evil.test/x.png)'));
    }

    public function test_board_background_css_thay_gia_tri_la_bang_mac_dinh(): void
    {
        $this->assertSame('#AA6ADA', Board::safeBackground('#AA6ADA'));
        $this->assertSame(Board::defaultBackground(), Board::safeBackground('url(evil)'));
        $this->assertSame(Board::defaultBackground(), Board::safeBackground(null));
    }

    public function test_board_background_rule_bao_loi_khi_khong_hop_le(): void
    {
        $validator = validator(
            ['background' => 'url(evil)'],
            ['background' => [Board::backgroundRule()]]
        );

        $this->assertTrue($validator->fails());
        $this->assertSame('Phông nền của bảng không hợp lệ.', $validator->errors()->first('background'));
    }
}
