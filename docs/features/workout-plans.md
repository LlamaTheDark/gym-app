# Workout Plans

The workout-plan feature is implemented in `src/WorkoutPlan/` and rendered with
templates under `views/workoutplans/`.

## Plan model

A user-owned workout plan has a name and one or more ordered items. Each item
stores an exercise, sets, reps, and a positive position. Weight, RPE, notes, and
goal-counting state are deliberately not part of a reusable plan.

Plans can be created from scratch or copied from every exercise-log row on a
selected `America/Denver` calendar day. Day copying preserves log display order,
including repeated exercises, while retaining only exercise, sets, and reps.

## Editing and enactment

The create and edit form supports adding, removing, and moving items. Plan updates
replace all items in one transaction. Enactment presents a review form where the
workout time, sets, and reps can change without changing exercise identities.

Enacting inserts every item into `exercise_log` in one transaction. New entries
share the selected time, count toward muscle-group goals, have blank weight, RPE,
and notes, and are appended after existing entries on that local day. Any failure
rolls back the complete workout.

## Pinned category preview

The detail page previews every pinned muscle-group category for the current week.
Planned credited sets are added to current credited sets, but each member muscle
group is capped at its own weekly goal before category totals are summed. This
matches dashboard category progress. Ordinary pinned goals are not displayed or
updated by workout plans.
