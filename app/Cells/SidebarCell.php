<?php

namespace App\Cells;

use App\Models\MenuModel;

class SidebarCell
{
    public function render(): string
    {
        $menuModel = new MenuModel();
        $parentMenus = $menuModel->getParentMenu();
        $childMenus = [];

        foreach ($parentMenus as $pm) {
            $childMenus[$pm['id']] = $menuModel->getMenuByRole((string) session('role'), (int) $pm['id']);
        }
        return view('layouts/sidebar_items', [
            'pmenus' => $parentMenus,
            'cmenus' => $childMenus,
        ]);
    }
}
