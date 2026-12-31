<?php
/** #27 step 3 batch 2: Who Am I results are stored under the run (slug number), not the course week. */
t( 'Who Am I status uses the run from its slug, not the week it now sits in', function () {
    eq( MFSD_Parent_Portal_Data::status_week( 'personality_test_week_1', 2 ), 1 );
    eq( MFSD_Parent_Portal_Data::status_week( 'personality_test_week_2', 5 ), 2 );
} );
t( 'a RAG is looked up under its own week (rag_week_N → N), wherever it sits (review S7)', function () {
    eq( MFSD_Parent_Portal_Data::status_week( 'rag_week_3', 3 ), 3 );
    eq( MFSD_Parent_Portal_Data::status_week( 'rag_week_5', 4 ), 5 );
} );
t( 'every other task keeps the course week', function () {
    eq( MFSD_Parent_Portal_Data::status_week( 'super_strengths', 2 ), 2 );
} );

t( 'RAG details exist for every week up to 6 (review S7)', function () {
    eq( MFSD_Parent_Portal_Data::is_rag_slug( 'rag_week_6' ), true );
    eq( MFSD_Parent_Portal_Data::is_rag_slug( 'rag_week_10' ), true );
    eq( MFSD_Parent_Portal_Data::is_rag_slug( 'super_strengths' ), false );
} );
