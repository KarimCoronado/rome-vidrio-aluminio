use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\MorphMany;

    public function quotes(): BelongsToMany
    {
        return $this->belongsToMany(Quote::class)
            ->withPivot('width_cm', 'height_cm', 'quantity', 'notes')
            ->withTimestamps();
    }

    public function images(): MorphMany
    {
        return $this->morphMany(Image::class, 'imageable');
    }