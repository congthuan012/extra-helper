<?php


namespace Thuan\ExtraHelper\Repositories;

use Thuan\ExtraHelper\Contracts\Repositories\RepositoryInterface;

abstract class BaseRepository implements RepositoryInterface
{
/**
     * @var \Illuminate\Database\Eloquent\Model|integer|string
     */
    protected $model;

    /**
     * @var Collection|mixed
     */
    protected $data;

    public function __construct()
    {
        $this->setModel();
    }

    abstract public function getModel();

    protected function setModel()
    {
        $this->model = app()->make(
            $this->getModel()
        );
    }

    public function find(int $id, string $column = 'id'): mixed
    {
        return $this->model->where($column, $id)->first();
    }
    
    /**
     * Update multiple rows with different conditions using CASE WHEN
     * 
     * @param string|array $columnCondition Condition column name or array of condition columns
     * @param string|array $columnUpdate Update column name or array of update columns
     * @param array $arrDataUpdate Array of update data. 
     *                             - If $columnUpdate is string: ['condition_value' => 'update_value', ...]
     *                             - If $columnUpdate is array: ['condition_value' => ['col1' => 'val1', 'col2' => 'val2'], ...]
     * @param array $additionalConditions Additional conditions (optional) Ex: ['del_flg' => 0]
     * @return bool
     */
    public function updateCaseWhen($columnCondition, $columnUpdate, array $arrDataUpdate = [], array $additionalConditions = []): bool {
        if (empty($arrDataUpdate)) {
            return false;
        }

        $conditionKeys = array_keys($arrDataUpdate);
        if (empty($conditionKeys)) {
            return false;
        }

        $table = $this->model->getTable();
        $bindings = [];

        // Handle condition: support string or array
        $isMultiCondition = is_array($columnCondition);
        $conditionColumns = $isMultiCondition ? $columnCondition : [$columnCondition];

        // Handle update column: support string or array
        $isMultiUpdate = is_array($columnUpdate);
        $updateColumns = $isMultiUpdate ? $columnUpdate : [$columnUpdate];

        // Build SET part with CASE WHEN
        $setClauses = [];
        foreach ($updateColumns as $updateCol) {
            $caseWhen = "`{$updateCol}` = CASE ";
            
            foreach ($arrDataUpdate as $conditionValue => $updateValue) {
                // Handle condition WHEN
                if ($isMultiCondition) {
                    // Multiple conditions: $arrDataUpdate has key is array or object
                    if (is_array($conditionValue)) {
                        $whenConditions = [];
                        foreach ($conditionColumns as $idx => $condCol) {
                            $condVal = $conditionValue[$condCol] ?? $conditionValue[$idx] ?? null;
                            $bindings[] = $condVal;
                            $whenConditions[] = "`{$condCol}` = ?";
                        }
                        $caseWhen .= "WHEN " . implode(" AND ", $whenConditions) . " THEN ";
                    } else {
                        // Fallback: use first condition column
                        $bindings[] = $conditionValue;
                        $caseWhen .= "WHEN `{$conditionColumns[0]}` = ? THEN ";
                    }
                } else {
                    // One condition
                    $bindings[] = $conditionValue;
                    $caseWhen .= "WHEN `{$columnCondition}` = ? THEN ";
                }

                // Handle update value
                if ($isMultiUpdate) {
                    // Multiple update columns
                    if (is_array($updateValue)) {
                        $updateVal = $updateValue[$updateCol] ?? null;
                    } else {
                        // If only one value but multiple columns, use first column
                        $updateVal = ($updateCol === $updateColumns[0]) ? $updateValue : null;
                    }
                } else {
                    // One update column
                    $updateVal = $updateValue;
                }

                if ($updateVal === null) {
                    $caseWhen .= "NULL ";
                } else {
                    $bindings[] = $updateVal;
                    $caseWhen .= "? ";
                }
            }
            
            $caseWhen .= "ELSE `{$updateCol}` END";
            $setClauses[] = $caseWhen;
        }

        // Build WHERE part
        $whereClauses = [];
        
        if ($isMultiCondition) {
            // Multiple conditions: create OR for each condition
            $orConditions = [];
            foreach ($conditionKeys as $conditionValue) {
                if (is_array($conditionValue)) {
                    $andConditions = [];
                    foreach ($conditionColumns as $idx => $condCol) {
                        $condVal = $conditionValue[$condCol] ?? $conditionValue[$idx] ?? null;
                        $bindings[] = $condVal;
                        $andConditions[] = "`{$condCol}` = ?";
                    }
                    $orConditions[] = "(" . implode(" AND ", $andConditions) . ")";
                } else {
                    // Fallback: use first condition column
                    $bindings[] = $conditionValue;
                    $orConditions[] = "`{$conditionColumns[0]}` = ?";
                }
            }
            if (!empty($orConditions)) {
                $whereClauses[] = "(" . implode(" OR ", $orConditions) . ")";
            }
        } else {
            // One condition: use WHERE IN
            $placeholders = implode(',', array_fill(0, count($conditionKeys), '?'));
            $whereClauses[] = "`{$columnCondition}` IN ({$placeholders})";
            foreach ($conditionKeys as $key) {
                $bindings[] = $key;
            }
        }

        // Add additional conditions (default is del_flg)
        if (empty($additionalConditions)) {
            $whereClauses[] = "(del_flg = 0 OR del_flg IS NULL)";
        } else {
            foreach ($additionalConditions as $col => $val) {
                if ($val === null) {
                    $whereClauses[] = "`{$col}` IS NULL";
                } else {
                    $bindings[] = $val;
                    $whereClauses[] = "`{$col}` = ?";
                }
            }
        }

        // Build final SQL
        $sql = "UPDATE `{$table}` SET " . implode(", ", $setClauses) . " WHERE " . implode(" AND ", $whereClauses);
        
        return DB::update($sql, $bindings) !== false;
    }
}