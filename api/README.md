# Routes JSON
L'URL est `api/index.php?route=...`.

- POST auth/register, auth/login, auth/logout; GET auth/me
- GET enquetes, enquetes/{id}; POST enquetes; PUT/DELETE enquetes/{id}
- GET mes-enquetes
- POST indices, hypotheses; PUT/DELETE indices/{id}, hypotheses/{id}
- GET/POST tentatives

Toutes les réponses ont `success`. Les erreurs de formulaire ont `errors` indexé par champ.
