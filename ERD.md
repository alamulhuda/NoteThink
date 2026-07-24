# Entity Relationship Diagram

## Tables & Columns

### users
| Column | Type | Constraints |
|---|---|---|
| id | bigint unsigned | PK |
| name | varchar(255) | |
| email | varchar(255) | UNIQUE |
| email_verified_at | timestamp | nullable |
| password | varchar(255) | |
| remember_token | varchar(100) | nullable |
| active_workspace_id | bigint unsigned | FK → workspaces.id, nullable |
| created_at | timestamp | nullable |
| updated_at | timestamp | nullable |

### workspaces
| Column | Type | Constraints |
|---|---|---|
| id | bigint unsigned | PK |
| user_id | bigint unsigned | FK → users.id |
| name | varchar(255) | |
| created_at | timestamp | nullable |
| updated_at | timestamp | nullable |

### projects
| Column | Type | Constraints |
|---|---|---|
| id | bigint unsigned | PK |
| user_id | bigint unsigned | FK → users.id |
| workspace_id | bigint unsigned | FK → workspaces.id, nullable |
| name | varchar(255) | |
| created_at | timestamp | nullable |
| updated_at | timestamp | nullable |

### task_groups
| Column | Type | Constraints |
|---|---|---|
| id | bigint unsigned | PK |
| project_id | bigint unsigned | FK → projects.id |
| name | varchar(255) | |
| position | unsigned int | default 0 |
| created_at | timestamp | nullable |
| updated_at | timestamp | nullable |

### tasks
| Column | Type | Constraints |
|---|---|---|
| id | bigint unsigned | PK |
| task_group_id | bigint unsigned | FK → task_groups.id |
| title | varchar(255) | |
| content | longtext | nullable |
| completed | boolean | default false |
| due_date | date | nullable |
| priority | varchar(255) | |
| position | unsigned int | default 0 |
| is_archived | boolean | default false |
| created_at | timestamp | nullable |
| updated_at | timestamp | nullable |

### notes
| Column | Type | Constraints |
|---|---|---|
| id | char(36) | PK (UUID) |
| user_id | bigint unsigned | FK → users.id, nullable |
| title | varchar(255) | default 'Untitled' |
| content | text | nullable |
| is_archived | boolean | default false |
| created_at | timestamp | nullable |
| updated_at | timestamp | nullable |

## Relationships

```
users
├──< workspaces (user_id)
│   └──< projects (workspace_id)
│       └──< task_groups (project_id)
│           └──< tasks (task_group_id)
├──< notes (user_id)
└──> workspaces (active_workspace_id)
```

## Legend

```
──<  one-to-many (hasMany / belongsTo)
──>  belongsTo (nullable)
PK   Primary Key
FK   Foreign Key
```
