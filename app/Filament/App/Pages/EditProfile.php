<?php

namespace App\Filament\App\Pages;

use App\Models\Barangay;
use Filament\Auth\Pages\EditProfile as BaseEditProfile;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Schema;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

class EditProfile extends BaseEditProfile
{
    public function form(Schema $schema): Schema
    {
        return $schema->components([
            FileUpload::make('profile_photo_path')
                ->label('Profile photo (JPG or PNG, max 2 MB)')
                ->disk('local')
                ->directory('applicants/photos')
                ->visibility('private')
                ->image()
                ->acceptedFileTypes(['image/jpeg', 'image/png'])
                ->maxSize(2048),
            TextInput::make('first_name')
                ->required()
                ->maxLength(100),
            TextInput::make('middle_initial')
                ->required()
                ->length(1)
                ->regex('/^[A-Za-z]$/')
                ->validationMessages([
                    'regex' => 'Middle initial must be a single letter.',
                ]),
            TextInput::make('last_name')
                ->required()
                ->maxLength(100),
            $this->getEmailFormComponent(),
            TextInput::make('contact_number')
                ->placeholder('09XXXXXXXXX')
                ->required()
                ->regex('/^(09|\+639)\d{9}$/')
                ->validationMessages([
                    'regex' => 'Use 09XXXXXXXXX or +639XXXXXXXXX.',
                ])
                ->unique(ignoreRecord: true),
            Select::make('barangay_id')
                ->label('Barangay (Lopez, Quezon)')
                ->relationship('barangay', 'name')
                ->searchable()
                ->preload()
                ->required(),
            TextInput::make('street_address')
                ->label('House no., street, purok or sitio')
                ->required()
                ->maxLength(255),
            $this->getPasswordFormComponent(),
            $this->getPasswordConfirmationFormComponent(),
        ]);
    }

    protected function handleRecordUpdate(Model $record, array $data): Model
    {
        $first = Str::squish($data['first_name']);
        $last = Str::squish($data['last_name']);
        $initial = Str::upper(Str::squish($data['middle_initial']));
        $street = Str::squish($data['street_address']);
        $barangay = Barangay::findOrFail((int) $data['barangay_id']);

        $phone = preg_replace('/[\s-]+/', '', trim($data['contact_number']));
        if (str_starts_with($phone, '+63')) {
            $phone = '0' . substr($phone, 3);
        }

        $data['first_name'] = $first;
        $data['last_name'] = $last;
        $data['middle_initial'] = $initial;
        $data['street_address'] = $street;
        $data['contact_number'] = $phone;
        $data['name'] = "{$first} {$initial}. {$last}";
        $data['address'] = "{$street}, Barangay {$barangay->name}, Lopez, Quezon";

        return parent::handleRecordUpdate($record, $data);
    }
}