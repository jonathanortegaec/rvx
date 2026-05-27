<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up()
    {
        Schema::create('internal_assign_package_type', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('internal_assign_id');
            $table->unsignedBigInteger('catalog_id');
            $table->integer('quantity')->default(0);
            $table->timestamps();

            $table->foreign('internal_assign_id')->references('id')->on('internal_assigns')->onDelete('cascade');
            $table->foreign('catalog_id')->references('id')->on('catalogs')->onDelete('restrict');
        });
    }

    public function down()
    {
        Schema::dropIfExists('internal_assign_package_type');
    }
};
