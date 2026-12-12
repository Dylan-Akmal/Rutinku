<?php

namespace App\Notifications;

use Carbon\CarbonImmutable;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class WeeklyRecapNotification extends Notification
{
    use Queueable;

    /**
     * @param  list<array<string, mixed>>  $rows  satu baris per kebiasaan: emoji, name, dan hasil StreakCalculator::period()
     */
    public function __construct(
        public CarbonImmutable $weekStart,
        public CarbonImmutable $weekEnd,
        public array $rows,
    ) {}

    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $range = $this->weekStart->locale('id')->translatedFormat('j F')
            .' sampai '
            .$this->weekEnd->locale('id')->translatedFormat('j F Y');

        $mail = (new MailMessage)
            ->subject('Rekap mingguan Rutinku: '.$range)
            ->greeting('Halo, '.$notifiable->name.'!')
            ->line('Berikut rekap kebiasaanmu untuk '.$range.'.');

        foreach ($this->rows as $row) {
            $mail->line($this->describe($row));
        }

        $rates = array_values(array_filter(array_column($this->rows, 'rate'), fn ($rate) => $rate !== null));
        if ($rates !== []) {
            $mail->line('Rata-rata keberhasilan: '.round(array_sum($rates) / count($rates)).'%.');
        }

        return $mail
            ->line('Semangat untuk minggu ini!')
            ->salutation('Salam, Rutinku');
    }

    private function describe(array $row): string
    {
        $label = $row['emoji'].' '.$row['name'].': ';

        if ($row['unit'] === 'week') {
            $status = $row['completed'] > 0 ? 'target mingguan tercapai' : 'target mingguan belum tercapai';

            return $label.$status.' ('.$row['completed_days'].' kali).';
        }

        if ($row['scheduled'] === 0) {
            return $label.'tidak ada jadwal minggu ini.';
        }

        return $label.$row['completed'].' dari '.$row['scheduled'].' hari terjadwal ('.$row['rate'].'%).';
    }
}