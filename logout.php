<?php
// Destroy session and cookies
require 'includes/functions.php';
end_login();
redirect('login.php?logout=1');
