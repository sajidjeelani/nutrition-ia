<?php
namespace App\Console\Commands;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\{Crypt,Storage};
final class AccountMailPreview extends Command
{
    protected $signature='seve:mail-preview {email}';
    protected $description='Export the latest encrypted local-only account email to a private HTML file';
    public function handle(): int
    {
        if (!app()->environment('local')) { $this->error('Local environment only.'); return self::FAILURE; }
        $key=hash('sha256',strtolower(trim($this->argument('email'))));
        $disk=Storage::disk('local'); $path='account-mail/'.$key.'.capture';
        if (!$disk->exists($path)) { $this->error('No captured message.'); return self::FAILURE; }
        $capture=json_decode(Crypt::decryptString($disk->get($path)),true,flags:JSON_THROW_ON_ERROR);
        if (\Illuminate\Support\Carbon::parse($capture['created_at'])->addHours(1)->isPast()) { $this->error('Capture expired.'); return self::FAILURE; }
        $preview='account-mail/'.$key.'.html'; $disk->put($preview,$capture['html']);
        $this->line('Private local preview: '.$disk->path($preview));
        $this->warn('Contains a security link. Open locally, do not share, and delete after QA. No external email was sent.');
        return self::SUCCESS;
    }
}
