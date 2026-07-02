<?php

namespace App\Filament\Pages;

use Filament\Pages\Page;
use Filament\Support\Icons\Heroicon;

class SetupWizard extends Page
{
    protected string $view = 'filament.pages.setup-wizard';

    protected static string|\BackedEnum|null $navigationIcon = Heroicon::OutlinedListBullet;

    protected static string|\UnitEnum|null $navigationGroup = 'Dashboard';

    protected static ?string $title = 'Setup Wizard';
}
