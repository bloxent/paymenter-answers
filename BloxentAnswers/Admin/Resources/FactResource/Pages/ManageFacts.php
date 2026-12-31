<?php

namespace Paymenter\Extensions\Others\BloxentAnswers\Admin\Resources\FactResource\Pages;

use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ManageRecords;
use Paymenter\Extensions\Others\BloxentAnswers\Admin\Resources\FactResource;

class ManageFacts extends ManageRecords
{
    protected static string $resource = FactResource::class;

    protected function getHeaderActions(): array
    {
        return [CreateAction::make()];
    }
}
