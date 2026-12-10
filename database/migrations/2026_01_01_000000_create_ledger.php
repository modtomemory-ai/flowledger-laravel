<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        DB::unprepared(<<<'SQL'
CREATE TABLE organizations (id bigserial PRIMARY KEY, name varchar(100) NOT NULL, synthetic boolean NOT NULL DEFAULT false);
CREATE TABLE organization_memberships (
 organization_id bigint NOT NULL REFERENCES organizations, user_id bigint NOT NULL REFERENCES users ON DELETE CASCADE,
 role text NOT NULL CHECK (role IN ('owner','administrator','developer','viewer')), PRIMARY KEY (organization_id,user_id)
);
CREATE INDEX memberships_by_user ON organization_memberships(user_id);
CREATE TABLE customers (
 id uuid PRIMARY KEY, organization_id bigint NOT NULL REFERENCES organizations, name varchar(120) NOT NULL, email varchar(254) NOT NULL,
 stripe_id text, created_at timestamptz NOT NULL DEFAULT now(), UNIQUE(organization_id,id), UNIQUE(organization_id,email)
);
CREATE TABLE integrations (
 id uuid PRIMARY KEY, organization_id bigint NOT NULL REFERENCES organizations, provider text NOT NULL CHECK (provider IN ('stripe','mock','fixture')),
 credentials text, created_at timestamptz NOT NULL DEFAULT now(), UNIQUE(organization_id,provider), UNIQUE(organization_id,id)
);
CREATE TABLE payments (
 id uuid PRIMARY KEY, organization_id bigint NOT NULL REFERENCES organizations, customer_id uuid NOT NULL, request_key uuid NOT NULL,
 amount bigint NOT NULL CHECK(amount>0), currency char(3) NOT NULL, status text NOT NULL DEFAULT 'pending' CHECK (status IN ('pending','failed','succeeded','partially_refunded','refunded')),
 refunded bigint NOT NULL DEFAULT 0 CHECK(refunded>=0 AND refunded<=amount), intent text UNIQUE, checkout text UNIQUE,
 created_at timestamptz NOT NULL DEFAULT now(), UNIQUE(organization_id,request_key), FOREIGN KEY(organization_id,customer_id) REFERENCES customers(organization_id,id)
);
CREATE TABLE webhook_events (
 id uuid PRIMARY KEY, organization_id bigint NOT NULL, integration_id uuid NOT NULL, provider_event text NOT NULL, type text NOT NULL,
 payload jsonb NOT NULL, state text NOT NULL DEFAULT 'pending' CHECK(state IN ('pending','processed','failed')), tries integer NOT NULL DEFAULT 0,
 dispatch_after timestamptz NOT NULL DEFAULT now(), available_at timestamptz NOT NULL DEFAULT now(), created_at timestamptz NOT NULL DEFAULT now(), UNIQUE(integration_id,provider_event),
 FOREIGN KEY(organization_id,integration_id) REFERENCES integrations(organization_id,id)
);
CREATE INDEX inbox_due ON webhook_events(available_at) WHERE state='pending';
CREATE TABLE webhook_attempts (
 id bigserial PRIMARY KEY, webhook_event_id uuid NOT NULL REFERENCES webhook_events, outcome text NOT NULL, created_at timestamptz NOT NULL DEFAULT now()
);
CREATE TABLE audit_logs (
 id bigserial PRIMARY KEY, organization_id bigint NOT NULL REFERENCES organizations, user_id bigint REFERENCES users ON DELETE SET NULL,
 action text NOT NULL, subject text NOT NULL, created_at timestamptz NOT NULL DEFAULT now()
);
CREATE INDEX audit_by_org ON audit_logs(organization_id, created_at DESC);
CREATE INDEX payments_by_org ON payments(organization_id, created_at DESC);
CREATE INDEX events_by_org ON webhook_events(organization_id, created_at DESC);
CREATE TABLE personal_access_tokens (
 id bigserial PRIMARY KEY, tokenable_type varchar(255) NOT NULL, tokenable_id bigint NOT NULL, organization_id bigint NOT NULL REFERENCES organizations,
 name varchar(255) NOT NULL, token varchar(64) NOT NULL UNIQUE, abilities text, last_used_at timestamp, expires_at timestamp, created_at timestamp, updated_at timestamp
);
CREATE INDEX tokens_by_user ON personal_access_tokens(tokenable_type,tokenable_id);
SQL);
    }

    public function down(): void
    {
        DB::statement('DROP TABLE personal_access_tokens, audit_logs, webhook_attempts, webhook_events, payments, integrations, customers, organization_memberships, organizations');
    }
};
