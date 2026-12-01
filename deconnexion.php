<?php
require_once __DIR__ . '/includes/bootstrap.php';

deconnecter_utilisateur();
flash_add('success', 'Vous êtes déconnecté. À bientôt !');
redirect('index.php');
