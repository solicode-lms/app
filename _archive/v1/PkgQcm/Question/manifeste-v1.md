# Manifeste d'Archive V1 : PkgQcm / Question

- **Date d'archivage :** 2026-12-26 17:59
- **Entité cible :** modules/PkgQcm/Models/Question.php
- **Archive :** _archive/v1/PkgQcm/Question/

## 1. Fichiers Custom & Modifiés Archivés (V1)
- Models/Question.php
- Models/Enums/QuestionTypeEnum.php
- Services/QuestionService.php
- Routes/QuestionRoute.custom.php
- resources/lang/fr/question.php
- resources/views/question/custom/forms/type.blade.php
- resources/views/question/custom/import_ia.blade.php

## 2. Spécifications Métier à Adapter en V3 par agent-solicode-lms
- QuestionTypeEnum + beforeCreateRules + importFromJson + suppression viewState dans initFieldsFilterable
