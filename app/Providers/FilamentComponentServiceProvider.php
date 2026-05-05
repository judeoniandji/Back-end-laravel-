<?php

namespace App\Providers;

use Filament\Actions\Action;
use Filament\Infolists\Components\Entry;
use Filament\Schemas\Components\Component;
// use Filament\Tables\Actions\Action as TableAction;
use Filament\Tables\Columns\Column;
use Illuminate\Support\ServiceProvider;

class FilamentComponentServiceProvider extends ServiceProvider
{
    // public function boot(): void
    // {
    //     $adminCheck = fn () => auth()->user()?->hasAnyRole(['admin', 'super_admin']);

    //     $classes = [
    //         Component::class,
    //         Column::class,
    //         Entry::class,
    //         Action::class,
    //         // TableAction::class,
    //     ];

    //     foreach ($classes as $class) {
    //         $class::macro('adminOnly', function () use ($adminCheck) {
    //             /** @var mixed $this */
    //             // Le @var mixed ci-dessus enlève l'erreur Intelephense
    //             return $this->visible($adminCheck);
    //         });
    //     }
    // }
}
