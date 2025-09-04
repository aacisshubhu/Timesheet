<?php

namespace Wowdash\Http\Lib\Database;

use Illuminate\Database\Schema\Blueprint;

trait DefaultsFields
{
    public function defaultsFields($table)
    {
        $table->unsignedBigInteger('co_no')->default(1);
        $table->boolean('is_deleted')->default(0);
        $table->boolean('is_active')->default(1);
        $table->unsignedBigInteger('userc_id')->nullable();
        $table->unsignedBigInteger('useru_id')->nullable();
        $table->unsignedBigInteger('userd_id')->nullable();
        $table->timestamp('deleted_at')->nullable();
    }

    public function unsignedDefaultsFields(Blueprint $table)
    {
        $table->unsignedBigInteger('co_no')->default(1);
        $table->boolean('is_deleted')->default(0);
        $table->boolean('is_active')->default(1);
        $table->unsignedBigInteger('userc_id')->default(0);
        $table->unsignedBigInteger('useru_id')->nullable();
        $table->unsignedBigInteger('userd_id')->nullable();
        $table->timestamp('deleted_at')->nullable();
    }

    public function defaultFieldsDown($table)
    {
        $table->dropColumn('co_no');
        $table->dropColumn('is_deleted');
        $table->dropColumn('is_active');
        $table->dropColumn('userc_id');
        $table->dropColumn('useru_id');
        $table->dropColumn('userd_id');
        $table->dropColumn('deleted_at');
    }

    public function defaultsFieldsNew($table)
    {
        $table->boolean('is_deleted')->default(0);
        $table->boolean('is_active')->default(1);
        $table->unsignedBigInteger('userc_id')->nullable();
        $table->string('userc_date')->nullable()->index();
        $table->string('userc_time')->nullable();
        $table->unsignedBigInteger('useru_id')->nullable();
        $table->date('useru_date')->nullable();
        $table->string('useru_time')->nullable();
        $table->bigInteger('progress_recid')->nullable()->index();
        $table->bigInteger('progress_recid_ident')->nullable()->index()->unique();
    }

}
