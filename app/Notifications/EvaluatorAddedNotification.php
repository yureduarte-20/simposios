<?php

namespace App\Notifications;

use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class EvaluatorAddedNotification extends Notification
{
    public function __construct(public readonly string $plainPassword) {}

    /**
     * @return list<string>
     */
    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        return (new MailMessage)
            ->subject('Seu acesso como avaliador foi criado')
            ->greeting('Olá, '.$notifiable->name.'!')
            ->line('Você foi cadastrado como avaliador no sistema de avaliação de trabalhos acadêmicos.')
            ->line('Utilize as credenciais abaixo para acessar o sistema:')
            ->line('**Login (e-mail):** '.$notifiable->email)
            ->line('**Senha:** '.$this->plainPassword)
            ->line('Recomendamos que você faça login agora e marque a opção "Lembrar de mim" para não precisar informar suas credenciais novamente durante a avaliação dos trabalhos.')
            ->action('Acessar o sistema', route('login'))
            ->line('Em caso de dúvidas, entre em contato com a coordenação do simpósio.');
    }
}
