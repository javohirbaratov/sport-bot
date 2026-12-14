<?php

namespace App\Enums;

enum ParticipantStep: string
{
    case Phone = 'phone';
    case StudyPlace = 'study_place';
    case Sport = 'sport';
    case Task = 'task';
    case Waiting = 'waiting';
}
