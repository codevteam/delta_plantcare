<?php

return [
    'required' => 'Le champ :attribute est obligatoire.', 'required_without' => 'Le champ :attribute est obligatoire lorsque :values est absent.', 'string' => 'Le champ :attribute doit être une chaîne.',
    'min' => ['string' => 'Le champ :attribute doit contenir au moins :min caractères.'], 'max' => ['string' => 'Le champ :attribute ne peut pas dépasser :max caractères.'], 'confirmed' => 'La confirmation de :attribute ne correspond pas.', 'unique' => ':attribute est déjà utilisé.',
    'attributes' => ['username' => "nom d'utilisateur", 'mobile' => 'mobile', 'password' => 'mot de passe', 'password_confirmation' => 'confirmation du mot de passe', 'identity' => "nom d'utilisateur ou mobile"],
];
