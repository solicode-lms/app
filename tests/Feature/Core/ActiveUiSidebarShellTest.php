<?php

namespace Tests\Feature\Core;

use Tests\TestCase;

class ActiveUiSidebarShellTest extends TestCase
{
    public function test_admin_layout_sets_sidebar_collapsed_before_first_paint_and_uses_static_shell_offset(): void
    {
        $layout = file_get_contents(resource_path('views/layouts/admin-tw.blade.php'));
        $this->assertNotFalse($layout);

        // Script anti-flash dans <head> avant <body>
        $headEnd = strpos($layout, '</head>');
        $sidebarScriptPos = strpos($layout, "localStorage.getItem('activeui-sidebar-collapsed')");
        $this->assertNotFalse($headEnd);
        $this->assertNotFalse($sidebarScriptPos);
        $this->assertLessThan($headEnd, $sidebarScriptPos);
        $this->assertStringContainsString("setAttribute('data-sidebar-collapsed', '1')", $layout);

        // Colonne principale décalée en CSS pur (.aui-main-shell), jamais dépendante d'Alpine au 1er rendu
        $this->assertStringContainsString('aui-main-shell', $layout);
        $this->assertStringNotContainsString(":class=\"\$store.activeUi.sidebarCollapsed ? 'lg:pl-[4.5rem]' : 'lg:pl-64'\"", $layout);
    }

    public function test_sidebar_and_topbar_use_anti_fouc_classes_and_modern_svg_toggle_button(): void
    {
        $sidebar = file_get_contents(resource_path('views/layouts/tw/_sidebar.blade.php'));
        $topbar = file_get_contents(resource_path('views/layouts/tw/_topbar.blade.php'));
        $componentsCss = file_get_contents(resource_path('css/design-system/components.css'));
        $adminTwJs = file_get_contents(resource_path('js/admin-tw.js'));

        $this->assertNotFalse($sidebar);
        $this->assertNotFalse($topbar);
        $this->assertNotFalse($componentsCss);
        $this->assertNotFalse($adminTwJs);

        // Sidebar : classe CSS anti-FOUC + avatar réduit + dépliage auto au clic parent
        $this->assertStringContainsString('class="aui-sidebar"', $sidebar);
        $this->assertStringContainsString('aui-sidebar-expanded-only', $sidebar);
        $this->assertStringContainsString('aui-sidebar-collapsed-only', $sidebar);
        $this->assertStringContainsString('setSidebarCollapsed(false)', $sidebar);
        $this->assertStringNotContainsString('x-show="!$store.activeUi.sidebarCollapsed || $store.activeUi.mobileSidebarOpen"', $sidebar);

        // Topbar : bouton .aui-sidebar-toggle avec SVG Panel-Left (zéro fa-indent / fa-outdent)
        $this->assertStringContainsString('data-aui-sidebar-toggle', $topbar);
        $this->assertStringContainsString('aui-sidebar-toggle-icon-collapse', $topbar);
        $this->assertStringContainsString('aui-sidebar-toggle-icon-expand', $topbar);
        $this->assertStringNotContainsString('fa-indent', $topbar);
        $this->assertStringNotContainsString('fa-outdent', $topbar);

        // CSS & JS : état réduit CSS pur + transitions activées uniquement après montage (aui-shell-ready)
        $this->assertStringContainsString('html[data-sidebar-collapsed="1"]', $componentsCss);
        $this->assertStringContainsString('html.aui-shell-ready .aui-sidebar', $componentsCss);
        $this->assertStringContainsString('html.aui-shell-ready .aui-main-shell', $componentsCss);
        $this->assertStringContainsString("classList.add('aui-shell-ready')", $adminTwJs);
        $this->assertStringContainsString("setAttribute('data-sidebar-collapsed', '1')", $adminTwJs);
    }
}
