<?php

namespace App\Filament\SuperAdmin\Resources\Schools\Pages;

use App\Filament\SuperAdmin\Resources\Schools\SchoolResource;
use App\Mail\SchoolCreatedMail;
use App\Models\School;
use App\Models\User;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\CreateRecord;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Override;
use Throwable;

class CreateSchool extends CreateRecord
{
    protected static string $resource = SchoolResource::class;

    #[Override]
    protected function handleRecordCreation(array $data): School
    {
        return DB::transaction(function () use ($data) {

            $school = School::create([
                'name' => $data['name'],
                'email' => $data['email'] ?? null,
                'phone' => $data['phone'] ?? null,
                'address' => $data['address'] ?? null,
                'city' => $data['city'] ?? null,
                'district' => $data['district'] ?? null,
                'province' => $data['province'] ?? null,
                'country' => $data['country'] ?? 'Nepal',
                'website' => $data['website'] ?? null,
                'principal_name' => $data['principal_name'] ?? null,
                'established_at' => $data['established_at'] ?? null,
                'logo' => $data['logo'] ?? null,
                'description' => $data['description'] ?? null,
                'status' => $data['status'] ?? true,
            ]);

            $admin = $this->createSchoolAdmin($school);

            $this->notifySchoolCreated($school, $admin);

            return $school;
        });
    }

    protected function createSchoolAdmin(School $school): ?User
    {
        if (blank($school->email)) {
            return null;
        }

        if (User::where('email', $school->email)->exists()) {
            return null;
        }

        $password = 'SCH'.random_int(10000, 99999);

        $admin = User::create([
            'school_id' => $school->id,
            'name' => $school->name.' Admin',
            'email' => $school->email,
            'password' => Hash::make($password),
            'role' => 'school_admin',
        ]);

        try {
            Mail::to($admin->email)->send(
                new SchoolCreatedMail($school->name, $admin->email, $password)
            );
        } catch (Throwable $exception) {
            report($exception);
        }

        return $admin;
    }

    protected function notifySchoolCreated(School $school, ?User $admin): void
    {
        $notification = Notification::make()
            ->success()
            ->title('School created')
            ->body('School created successfully.');

        if ($admin) {
            $notification->body('School created successfully. Admin credentials sent via email.');
        } elseif (filled($school->email)) {
            $notification->body('School created successfully, but no admin account was created because that email is already in use.');
        }

        $notification->send();
    }
}
