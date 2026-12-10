<?php
require __DIR__ . '/lib/bootstrap.php';
allow_methods(['POST']); verify_csrf(); logout_user(); redirect_to('login.php');
