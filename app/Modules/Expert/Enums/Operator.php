<?php

namespace App\Modules\Expert\Enums;

enum Operator: string
{
    case Less = '<';
    case AtMost = '<=';
    case Greater = '>';
    case AtLeast = '>=';
    case Equal = '=';
    case Different = '!=';
    case In = 'in';
    case Between = 'between';
    case Exists = 'exists';
}
