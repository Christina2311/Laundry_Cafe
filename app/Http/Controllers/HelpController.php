<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;

class HelpController extends Controller
{
    /**
     * The User Manual, in reading order.
     * [key => [title, owner only]]. Each key is a partial in resources/views/help/sections.
     * Staff are never sent the Owner-only parts.
     */
    private const SECTIONS = [
        'getting-started'  => ['Getting started', false],
        'pos-cafe'         => ['Point Of Sale: café orders', false],
        'pos-laundry'      => ['Point Of Sale: laundry orders', false],
        'laundry'          => ['Laundry page', false],
        'dashboard'        => ['Dashboard', true],
        'inventory'        => ['Inventory Management', true],
        'menu'             => ['Menu, recipes and add-ons', true],
        'laundry-services' => ['Laundry services and consumables', true],
        'purchases'        => ['Purchases, suppliers and budgets', true],
        'finance'          => ['Finance Report', true],
        'users'            => ['User Management', true],
        'settings'         => ['Settings', false],
        'messages'         => ['Messages you may see', false],
    ];

    public function index(Request $request)
    {
        $isOwner = $request->user()->isOwner();

        $sections = collect(self::SECTIONS)
            ->reject(fn ($section) => $section[1] && ! $isOwner)
            ->map(fn ($section) => ['title' => $section[0], 'owner_only' => $section[1]]);

        return view('help.index', [
            'sections' => $sections,
            'isOwner' => $isOwner,
        ]);
    }
}
