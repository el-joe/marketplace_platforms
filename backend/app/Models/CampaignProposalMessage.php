<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class CampaignProposalMessage extends Model
{
    use HasUuids;

    protected $fillable = ['campaign_proposal_id', 'author_type', 'author_id', 'body', 'attachment_path'];

    public function proposal(): BelongsTo
    {
        return $this->belongsTo(CampaignProposal::class, 'campaign_proposal_id');
    }
}
