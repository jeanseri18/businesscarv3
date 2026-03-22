<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class SubscriptionForm extends Model
{
    use HasFactory;

    /**
     * The attributes that are mass assignable.
     *
     * @var array<string>
     */
    protected $fillable = [
        'subscription_id',
        'last_name',
        'first_name',
        'parent_name',
        'cni_number',
        'age',
        'education_level',
        'location',
        'phone',
        'whatsapp',
        'email',
        'country',
        'nationality',
        'photo_path',
        'cni_photocopy_path',
        'professional_objectives',
        'managerial_experience',
        'region',
        'department',
        'commune',
        'sub_prefecture',
        'remuneration_level',
        'rccm_number',
        'dfe_number',
        'legal_form',
        'capital',
        'legal_representative_name',
        'legal_representative_quality',
        'subscriber_name',
        'subscriber_function',
        'subscriber_contact',
        'commission_rate',
        'offer_package',
    ];

    /**
     * The attributes that should be cast.
     *
     * @var array<string, string>
     */
    protected $casts = [
        'age' => 'integer',
        'capital' => 'decimal:2',
        'commission_rate' => 'decimal:2',
    ];

    /**
     * Get the subscription that owns the form.
     */
    public function subscription(): BelongsTo
    {
        return $this->belongsTo(Subscription::class);
    }

    /**
     * Get the full name attribute.
     */
    public function getFullNameAttribute(): string
    {
        return "{$this->first_name} {$this->last_name}";
    }

    /**
     * Get the photo URL attribute.
     */
    public function getPhotoUrlAttribute(): ?string
    {
        return $this->photo_path ? asset('storage/' . $this->photo_path) : null;
    }

    /**
     * Get the CNI photocopy URL attribute.
     */
    public function getCniPhotocopyUrlAttribute(): ?string
    {
        return $this->cni_photocopy_path ? asset('storage/' . $this->cni_photocopy_path) : null;
    }
}