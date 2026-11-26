<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * Log of every chatbot exchange; supplies examples for retraining (Section 4.3.4).
 */
class ChatbotInteraction extends Model
{
    protected $fillable = ['user_id', 'message', 'intent', 'confidence', 'source', 'answered', 'response'];

    protected function casts(): array
    {
        return ['confidence' => 'float', 'answered' => 'boolean'];
    }
}
