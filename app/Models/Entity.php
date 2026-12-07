<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Concerns\HasUuids;

class Entity extends Model
{
    use HasUuids;

    protected $fillable = ['tenant_id', 'name', 'code', 'legal_name', 'tax_number', 'address', 'logo_path', 'is_active'];
    protected function casts(): array { return ['is_active' => 'boolean']; }

    public function tenant() { return $this->belongsTo(Tenant::class); }
    public function businessUnits() { return $this->hasMany(BusinessUnit::class); }
    public function settings() { return $this->hasMany(EntitySetting::class); }
    public function fiscalYears() { return $this->hasMany(FiscalYear::class); }
    public function numberingProfiles() { return $this->hasMany(NumberingProfile::class); }
    public function accounts() { return $this->hasMany(Account::class); }
    public function accountMappings() { return $this->hasMany(AccountMapping::class); }
    public function journalEntries() { return $this->hasMany(JournalEntry::class); }
    public function groupAccountMappings() { return $this->hasMany(GroupAccountMapping::class); }
}
