<?php

return [
    'RsyncArgs' => [
        '--super',
        '--recursive',
        '--numeric-ids',
        '--perms',
        '--owner',
        '--group',
        '-D',
        '--times',
        '--links',
        '--hard-links',
        '--delete',
        '--delete-excluded',
        '--one-file-system',
        '--partial',
        '--log-format=log: %o %i %B %8U,%8G %9l %f%L',
        '--stats'
    ],
];
