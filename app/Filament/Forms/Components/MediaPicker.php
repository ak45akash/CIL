<?php

namespace App\Filament\Forms\Components;

use App\Actions\Media\StoreMediaFile;
use App\Enums\MediaKind;
use App\Exceptions\DuplicateMediaException;
use App\Exceptions\MediaRejectedException;
use App\Filament\Resources\MediaFiles\Actions\MediaUploadFields;
use App\Models\Media\MediaFile;
use Filament\Forms\Components\Select;
use Filament\Notifications\Notification;
use Filament\Support\Exceptions\Halt;
use Illuminate\Database\Eloquent\Builder;

/**
 * Choose an existing media library file (searchable, with thumbnails) or
 * upload a new one in place. Stores the media file ID.
 *
 *     MediaPicker::make('featured_media_id')->kinds([MediaKind::Image])
 */
class MediaPicker extends Select
{
    /** @var list<MediaKind> */
    protected array $kinds = [];

    protected function setUp(): void
    {
        parent::setUp();

        $this->searchable()
            ->allowHtml()
            ->native(false)
            ->placeholder('Search the media library…')
            ->options(fn () => $this->toOptions($this->query()->latest()->limit(20)->get()))
            ->getSearchResultsUsing(fn (string $search) => $this->toOptions(
                $this->query()
                    ->where(fn (Builder $q) => $q->where('title', 'like', "%{$search}%")->orWhere('original_filename', 'like', "%{$search}%"))
                    ->latest()->limit(30)->get(),
            ))
            ->getOptionLabelUsing(fn ($value) => ($media = MediaFile::with('derivatives')->find($value)) ? $this->optionHtml($media) : null)
            ->rule(fn () => function (string $attribute, $value, \Closure $fail) {
                if (filled($value) && ! $this->query()->whereKey($value)->exists()) {
                    $fail('Choose a file of the right type from the media library.');
                }
            })
            ->createOptionForm(fn () => [MediaUploadFields::file('file', multiple: false, kinds: $this->getKinds())])
            ->createOptionModalHeading('Upload to the media library')
            ->createOptionUsing(function (array $data) {
                $file = is_array($data['file']) ? reset($data['file']) : $data['file'];

                try {
                    return app(StoreMediaFile::class)->handle(auth()->user(), $file->getRealPath(), $file->getClientOriginalName())->getKey();
                } catch (DuplicateMediaException $e) {
                    Notification::make()->info()->title('Already in the library: using the existing file')->send();

                    return $e->existing->trashed() ? throw new Halt : $e->existing->getKey();
                } catch (MediaRejectedException $e) {
                    Notification::make()->danger()->title('Upload refused')->body($e->getMessage())->send();
                    throw new Halt;
                } finally {
                    @unlink($file->getRealPath());
                }
            });
    }

    /** @param list<MediaKind> $kinds */
    public function kinds(array $kinds): static
    {
        $this->kinds = $kinds;

        return $this;
    }

    /** @return list<MediaKind> */
    public function getKinds(): array
    {
        return $this->kinds ?: MediaKind::cases();
    }

    private function query(): Builder
    {
        return MediaFile::query()->with('derivatives')->whereIn('kind', array_map(fn ($k) => $k->value, $this->getKinds()));
    }

    private function toOptions($files): array
    {
        return $files->mapWithKeys(fn (MediaFile $m) => [$m->getKey() => $this->optionHtml($m)])->all();
    }

    private function optionHtml(MediaFile $media): string
    {
        $thumb = $media->thumbnailUrl() ?? asset('images/admin/placeholder-'.($media->isPdf() ? 'pdf' : ($media->isVideo() ? 'video' : 'file')).'.svg');

        return sprintf(
            '<span style="display:flex;align-items:center;gap:.5rem"><img src="%s" alt="" style="width:2.5rem;height:2rem;object-fit:cover;border-radius:.25rem;flex:none"><span>%s <span style="opacity:.6">· %s</span></span></span>',
            e($thumb), e($media->title), e($media->kind->label()),
        );
    }
}
