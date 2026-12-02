<?php

arch('tanpa fungsi debug')
    ->expect(['dd', 'dump', 'ray', 'var_dump'])
    ->not->toBeUsed();

arch('enum modul memakai backed enum string')
    ->expect('App\Modules')
    ->enums()
    ->toBeStringBackedEnums();
