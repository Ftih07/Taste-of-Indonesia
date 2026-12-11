<?php

namespace App\Models; // Defines the namespace for the News model, organizing it within the application's models.

use App\Models\Concerns\HasStableSlug;
use Carbon\Carbon; // Carbon library for advanced date and time manipulation.
use Illuminate\Database\Eloquent\Model; // Base Eloquent Model class.
use Illuminate\Database\Eloquent\SoftDeletes; // Trait to enable soft deletion functionality.

// Facade for string manipulation, used here for slug generation.

/**
 * Class News
 *
 * This Eloquent Model represents the 'news' table in the database.
 * It provides a structured way to interact with news article records,
 * including defining fillable attributes, handling data types,
 * implementing soft deletion, automatic slug generation (with uniqueness),
 * reading time estimation, and dynamic publication date handling.
 */
class News extends Model
{
    // Use the SoftDeletes trait to enable soft deleting records.
    // This means instead of permanent deletion, records will have their 'deleted_at'
    // timestamp set, allowing for easy restoration and historical data retention.
    use HasStableSlug, SoftDeletes;

    /**
     * The attributes that are mass assignable.
     *
     * These fields can be safely filled via mass assignment (e.g., `News::create([...])` or `->fill([...])->save()`).
     * It's a security feature in Laravel to prevent unintended attribute modifications.
     * Add any database column that you want to be mass assignable here.
     *
     * @var array
     */
    protected $fillable = [
        'title',          // The title of the news article.
        'image_news',     // Path or URL to the news article's main image.
        'writer',         // The author or writer of the news article.
        'time_read',      // Estimated reading time of the article (optional display field).
        'date_published', // The date and time when the news article was published.
        'desc',           // The main content or description of the news article.
        'meta_keywords',
        'status',         // The publication status of the news article (e.g., 'draft', 'published').
    ];

    /**
     * The attributes that should be cast to native types.
     *
     * This property defines how certain attributes should be converted when they are retrieved from
     * or set on the model. For example, 'datetime' means it will be automatically converted
     * to a Carbon instance, allowing for easy date/time manipulation.
     *
     * @var array
     */
    protected $casts = [
        'date_published' => 'datetime', // Casts 'date_published' to a Carbon datetime object.
    ];

    /**
     * Helper function to estimate the reading time of text.
     *
     * This private static method calculates an approximate reading time in minutes
     * based on the number of words in the provided text. It assumes an average
     * reading speed of 200 words per minute. HTML tags are stripped before counting words.
     *
     * @param  string  $text  The content whose reading time is to be estimated.
     * @return int The estimated reading time in minutes (rounded up).
     */
    protected static function estimateReadingTime(string $text): int
    {
        // Remove HTML tags from the text to get a clean word count.
        $wordCount = str_word_count(strip_tags($text));

        // Calculate reading time by dividing word count by 200 (words per minute) and rounding up.
        // E.g., 500 words / 200 = 2.5, ceil(2.5) = 3 minutes.
        return (int) ceil($wordCount / 200);
    }

    /**
     * Accessor for 'published_display' attribute.
     *
     * This "Accessor" automatically formats and returns a human-readable string
     * representing the news article's publication date and time whenever
     * `$news->published_display` is accessed. It ensures the time is displayed
     * in the 'Australia/Melbourne' timezone.
     */
    public function getPublishedDisplayAttribute(): string
    {
        // Get the publication date and set its timezone to 'Australia/Melbourne'.
        $date = $this->date_published->setTimezone('Australia/Melbourne');

        // Format the date into a readable string including time, timezone, day of week, month, date, and year.
        // E.g., "Published 9:30 AM AEST (Melbourne Time), Mon January 01, 2024"
        return 'Published '.$date->format('g:i A').' '.$date->format('T').' (Melbourne Time), '.$date->format('D F d, Y');
    }

    protected static function booted(): void
    {
        static::saving(function (News $news) {
            if ($news->isDirty('desc') || ! $news->exists) {
                $news->time_read = self::estimateReadingTime((string) $news->desc);
            }

            // First publication gets a timestamp (Melbourne time).
            if ($news->status === 'published' && empty($news->date_published)) {
                $news->date_published = now()->setTimezone('Australia/Melbourne');
            }
        });
    }

    protected function slugSource(): string
    {
        return (string) $this->title;
    }
}
