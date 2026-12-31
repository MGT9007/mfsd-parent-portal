<?php
/** #27 step 3 batch 3: Parent Portal weeks for a 6-week course (spec v1.5.0 section 6, Parent Portal). */
t( 'weeks shown: 1 to the course length, plus any week with tasks', function () {
    eq( MFSD_Parent_Portal_Data::weeks_to_show( array( 1, 2 ), 6 ), array( 1, 2, 3, 4, 5, 6 ) );
    eq( MFSD_Parent_Portal_Data::weeks_to_show( array( 1, 2, 7 ), 6 ), array( 1, 2, 3, 4, 5, 6, 7 ) );
    eq( MFSD_Parent_Portal_Data::weeks_to_show( array(), 0 ), array( 1 ) );
} );
t( 'week label: "Week N: title" from Course Manager, "Week N" with none', function () {
    eq( MFSD_Parent_Portal_Data::week_label( 4, 'Who I want to be' ), 'Week 4: Who I want to be' );
    eq( MFSD_Parent_Portal_Data::week_label( 4, 'Week 4' ), 'Week 4' );
    eq( MFSD_Parent_Portal_Data::week_label( 4, 'Week 4: Who I want to be' ), 'Week 4: Who I want to be' );
    eq( MFSD_Parent_Portal_Data::week_label( 4, '' ), 'Week 4' );
} );
t( 'open week: the first week with an unfinished activity (coming soon ignored), else the last', function () {
    $p = array(
        1 => array( 'a' => array( 'status' => 'completed' ) ),
        2 => array( 'b' => array( 'status' => 'completed' ), 'c' => array( 'status' => 'in_progress' ) ),
        3 => array( 'coming_soon' => array( 'status' => 'coming_soon' ) ),
    );
    eq( MFSD_Parent_Portal_Data::open_week( $p ), 2 );
    eq( MFSD_Parent_Portal_Data::open_week( array( 1 => array( 'a' => array( 'status' => 'completed' ) ), 2 => array( 'x' => array( 'status' => 'coming_soon' ) ) ) ), 1 );
    eq( MFSD_Parent_Portal_Data::open_week( array() ), 1 );
} );

t( 'week heading: same rule as the Quest Log, colon or dash, never doubled (review S4)', function () {
    eq( MFSD_Parent_Portal_Data::week_label( 4, 'Week 4 - Dreams' ), 'Week 4: Dreams' );
    eq( MFSD_Parent_Portal_Data::week_label( 4, 'week 4 – Dreams' ), 'Week 4: Dreams' );
    eq( MFSD_Parent_Portal_Data::week_label( 4, 'Week 4: Dreams' ), 'Week 4: Dreams' );
    eq( MFSD_Parent_Portal_Data::week_label( 4, 'Who I want to be' ), 'Week 4: Who I want to be' );
    eq( MFSD_Parent_Portal_Data::week_label( 4, ' Week 4 ' ), 'Week 4' );
} );

/* Shared week-title cases (review N2). The same list is in Quest Log, Parent Portal and SteveGPT tests. All for week 4. */
$__week_title_cases = array(
    array( '', 'Week 4' ),
    array( 'Week 4', 'Week 4' ),
    array( 'Dreams', 'Week 4: Dreams' ),
    array( 'Weekend plans', 'Week 4: Weekend plans' ),
    array( 'Week 4: Dreams', 'Week 4: Dreams' ),
    array( 'Week 4 - Dreams', 'Week 4: Dreams' ),
    array( "week 4 \u{2013} Dreams", 'Week 4: Dreams' ),
    array( "Week 4\u{2014}Dreams", 'Week 4: Dreams' ),
    array( "Week 4 \u{2011} Dreams", 'Week 4: Dreams' ),
    array( "Week 4 \u{2012} Dreams", 'Week 4: Dreams' ),
    array( "Week 4 \u{2015} Dreams", 'Week 4: Dreams' ),
    array( "Week 4 \u{2212} Dreams", 'Week 4: Dreams' ),
    array( "\u{00A0} Week 4: Dreams ", 'Week 4: Dreams' ),
    array( "Week 3\u{2013}4: What do I want?", 'Week 4: What do I want?' ),
    array( 'Week 3-4', 'Week 4' ),
    array( 'Week 4 - 3 big ideas', 'Week 4: 3 big ideas' ),
    array( 'Week 10', 'Week 4' ),
);
t( 'week heading: shared odd-title list, ranges and every dash (review N2)', function () use ( $__week_title_cases ) {
    foreach ( $__week_title_cases as [ $in, $out ] ) eq( MFSD_Parent_Portal_Data::week_label( 4, $in ), $out, json_encode( $in ) );
} );
