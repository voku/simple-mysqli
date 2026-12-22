<?php

declare(strict_types=1);

use Arrayy\Arrayy;
use voku\db\DB;
use voku\db\Helper;
use voku\db\Result;
use voku\helper\UTF8;

/**
 * Class SimpleDbTest
 *
 * @internal
 */
final class SimpleDbTest extends \PHPUnit\Framework\TestCase
{
    /**
     * @var DB
     */
    protected $db;

    /**
     * @var string
     */
    protected $tableName = 'test_page';

    /**
     * Call protected/private method of a class.
     *
     * @param object &$object     Instantiated object that we will run method on
     * @param string  $methodName Method name to call
     * @param array   $parameters array of parameters to pass into method
     *
     * @return mixed method return
     */
    public function invokeMethod(&$object, $methodName, array $parameters = [])
    {
        $reflection = new \ReflectionClass(\get_class($object));
        $method = $reflection->getMethod($methodName);
        $method->setAccessible(true);

        return $method->invokeArgs($object, $parameters);
    }

    protected function setUpNonVoid()
    {
        $this->db = DB::getInstance(
            'localhost',
            'root',
            '',
            'mysql_test',
            3306,
            'utf8',
            false,
            false,
            '',
            '',
            [
                'flags' => \MYSQLI_CLIENT_COMPRESS,
                're_connect' => true,

            ]
        );
    }

    public function testBasics()
    {
        $this->setUpNonVoid();

        // insert - true
        $pageArray = [
            'page_template' => 'tpl_new_中',
            'page_type'     => 'lall',
        ];
        $tmpId = $this->db->insert($this->tableName, $pageArray);

        // insert - false
        $false = $this->db->insert($this->tableName);
        static::assertFalse($false);

        // insert - false
        $false = $this->db->insert('', $pageArray);
        static::assertFalse($false);

        // select - true
        $result = $this->db->select($this->tableName, 'page_id = ' . (int) $tmpId);
        $tmpPage = $result->fetchObject();
        static::assertSame('tpl_new_中', $tmpPage->page_template);

        // select - true (but 0 results)
        $result = $this->db->select($this->tableName, 'page_id = -1');
        static::assertSame(0, $result->num_rows);

        // select - true
        $result = $this->db->select($this->tableName, 'page_id = ' . (int) $tmpId);
        $tmpPage = $result->fetchObject('stdClass');
        static::assertSame('tpl_new_中', $tmpPage->page_template);

        // select - true (but 0 results)
        $result = $this->db->select($this->tableName, 'page_id = -1');
        $result->fetchObject('stdClass');
        static::assertSame(0, $result->num_rows);

        // select - true
        $result = $this->db->select($this->tableName, 'page_id = ' . (int) $tmpId);

        /* @var $tmpPage Foobar */
        $tmpPage = $result->fetchObject(
            'Foobar',
            [
                [
                    'foo' => 1,
                    'bar' => 2,
                ],
            ]
        );

        static::assertSame(1, $tmpPage->foo);
        static::assertSame(2, $tmpPage->bar);
        static::assertTrue($tmpPage->test);
        static::assertNull($tmpPage->nothing);
        static::assertSame('tpl_new_中', $tmpPage->page_template);

        $tmpFooBar = new Foobar();
        $tmpFooBar->test = null;
        $tmpPage = $result->fetchObject($tmpFooBar, null, true);

        static::assertNull($tmpPage->foo);
        static::assertNull($tmpPage->bar);
        static::assertNull($tmpPage->test);
        static::assertNull($tmpPage->nothing);
        static::assertSame('tpl_new_中', $tmpPage->page_template);

        /* @var $tmpPages Foobar[] */
        $tmpPages = $result->fetchAllObject(
            'Foobar',
            [
                [
                    'foo' => 1,
                    'bar' => 2,
                ],
            ]
        );

        static::assertSame(1, $tmpPages[0]->foo);
        static::assertSame(2, $tmpPages[0]->bar);
        static::assertTrue($tmpPages[0]->test);
        static::assertNull($tmpPages[0]->nothing);
        static::assertSame('tpl_new_中', $tmpPages[0]->page_template);

        /* @var $tmpPages [] Foobar */
        $tmpPages = $result->fetchAllObject('Foobar');

        static::assertNull($tmpPages[0]->foo);
        static::assertNull($tmpPages[0]->bar);
        static::assertTrue($tmpPages[0]->test);
        static::assertSame('lall', $tmpPages[0]->page_type);
        static::assertSame('tpl_new_中', $tmpPages[0]->page_template);

        // update - true
        $pageArray = [
            'page_template' => 'tpl_update',
        ];
        $this->db->update($this->tableName, $pageArray, 'page_id = ' . (int) $tmpId);

        // update - false
        $false = $this->db->update($this->tableName, [], 'page_id = ' . (int) $tmpId);
        static::assertFalse($false);

        // update - false
        $false = $this->db->update($this->tableName, $pageArray, '');
        static::assertFalse($false);

        // update - false
        $false = $this->db->update($this->tableName, $pageArray, null);
        static::assertFalse($false);

        // update - false
        $false = $this->db->update('', $pageArray, 'page_id = ' . (int) $tmpId);
        static::assertFalse($false);

        // check (select)
        $result = $this->db->select($this->tableName, 'page_id = ' . (int) $tmpId);
        $tmpPage = $result->fetchAllObject();
        static::assertSame('tpl_update', $tmpPage[0]->page_template);

        // replace - true
        $data = [
            'page_id'       => 2,
            'page_template' => 'tpl_test',
            'page_type'     => 'öäü123',
        ];
        $tmpId = $this->db->replace($this->tableName, $data);

        // replace - false
        $false = $this->db->replace($this->tableName);
        static::assertFalse($false);

        // replace - false
        $false = $this->db->replace('', $data);
        static::assertFalse($false);

        $result = $this->db->select($this->tableName, 'page_id = ' . (int) $tmpId);
        $tmpPage = $result->fetchAllObject();
        static::assertSame('tpl_test', $tmpPage[0]->page_template);

        // delete - true
        $affected_rows = $this->db->delete($this->tableName, ['page_id' => $tmpId]);
        static::assertSame(1, $affected_rows);

        // delete - true (but 0 affected_rows)
        $affected_rows = $this->db->delete($this->tableName, ['page_id' => -1]);
        static::assertSame(0, $affected_rows);

        // delete - false
        $false = $this->db->delete('', ['page_id' => $tmpId]);
        static::assertFalse($false);

        // insert - true
        $pageArray = [
            'page_template' => 'tpl_new_中',
            'page_type'     => 'lall',
        ];
        $tmpId = $this->db->insert($this->tableName, $pageArray);

        // delete - nothing
        $false = $this->db->delete($this->tableName, '');
        static::assertFalse($false);

        // delete - false
        $false = $this->db->delete($this->tableName, null);
        static::assertFalse($false);

        // delete - true
        $false = $this->db->delete($this->tableName, 'page_id = ' . $this->db->escape($tmpId));
        static::assertSame(1, $false);

        // select - true
        $result = $this->db->select($this->tableName, ['page_id' => 2]);
        static::assertSame(0, $result->num_rows);

        $resultArray = $result->fetchArray();
        static::assertSame([], $resultArray);

        $resultArray = $result->fetchArrayy();
        static::assertSame([], $resultArray->getArray());

        // select - true
        $result = $this->db->select($this->tableName);
        static::assertTrue($result->num_rows > 0);

        // select - true (but empty)
        $result = $this->db->select($this->tableName, ['page_id' => -1]);
        static::assertSame(0, $result->num_rows);

        // select - false
        $false = $this->db->select($this->tableName, null);
        static::assertFalse($false);

        // select - false
        $false = $this->db->select('', ['page_id' => 2]);
        static::assertFalse($false);

        // insert - true (float)
        $pageArray = [
            'page_template' => 'tpl_new_中',
            'page_type'     => (float) 21.3123,
        ];
        $tmpId = $this->db->insert($this->tableName, $pageArray);

        // delete - true
        $delete = $this->db->delete($this->tableName, 'page_id = ' . $this->db->escape($tmpId));
        static::assertSame(1, $delete);

        // insert - true (int)
        $pageArray = [
            'page_template' => 'tpl_new_中',
            'page_type'     => (float) 213123,
        ];
        $tmpId = $this->db->insert($this->tableName, $pageArray);

        // delete - true
        $delete = $this->db->delete($this->tableName, 'page_id = ' . $this->db->escape($tmpId));
        static::assertSame(1, $delete);
    }

    public function testCache()
    {
        $this->setUpNonVoid();

        $_GET['testCache'] = 1;

        // no-cache
        $sql = 'SELECT * FROM ' . $this->tableName;
        $result = DB::execSQL($sql, false);
        if (\count($result) > 0) {
            $return = true;
        } else {
            $return = false;
        }
        static::assertTrue($return);

        // set cache
        $sql = 'SELECT * FROM ' . $this->tableName;
        $result = DB::execSQL($sql, true);
        if (\count($result) > 0) {
            $return = true;
        } else {
            $return = false;
        }
        static::assertTrue($return);

        $queryCount = $this->db->query_count;

        // use cache
        $sql = 'SELECT * FROM ' . $this->tableName;
        $result = DB::execSQL($sql, true);
        if (\count($result) > 0) {
            $return = true;
        } else {
            $return = false;
        }
        static::assertTrue($return);

        // check cache
        static::assertSame($queryCount, $this->db->query_count);
    }

    public function testCharset()
    {
        $this->setUpNonVoid();

        if (Helper::isUtf8mb4Supported($this->db) === true) {
            static::assertSame('utf8mb4', $this->db->get_charset());
        } else {
            static::assertSame('utf8', $this->db->get_charset());
        }

        $return = $this->db->set_charset('utf8');
        static::assertTrue($return);

        if (Helper::isUtf8mb4Supported($this->db) === true) {
            static::assertSame('utf8mb4', $this->db->get_charset());
        } else {
            static::assertSame('utf8', $this->db->get_charset());
        }
    }

    public function testCommit()
    {
        $this->setUpNonVoid();
        // start - test a transaction
        $this->db->beginTransaction();

        $data = [
            'page_template' => 'tpl_test_new4',
            'page_type'     => 'öäü',
        ];

        // will return the auto-increment value of the new row
        $resultInsert = $this->db->insert($this->tableName, $data);
        static::assertGreaterThan(1, $resultInsert);

        $data = [
            'page_type' => 'lall',
        ];
        $where = [
            'page_id' => $resultInsert,
        ];
        $this->db->update($this->tableName, $data, $where);

        $data = [
            'page_type' => 'lall',
            'page_lall' => 'öäü',
            // this will produce a mysql-error and a mysqli-rollback
        ];
        $where = [
            'page_id' => $resultInsert,
        ];
        $this->db->update($this->tableName, $data, $where);

        // end - test a transaction, with a commit!
        $this->db->commit();

        $where = [
            'page_id' => $resultInsert,
        ];
        $resultSelect = $this->db->select($this->tableName, $where);
        static::assertSame(1, $resultSelect->num_rows);
    }

    public function testIncrementAndDecrement()
    {
        $this->setUpNonVoid();

        $id = $this->db->insert($this->tableName, ['page_template' => '10', 'page_type' => 'increment']);
        static::assertGreaterThan(0, $id);

        $steps = [
            [['page_template +' => 1], '11'],
            [['page_template -' => '2'], '9'],
            [['page_template +' => 1.5], '10.5'],
            [['page_template -' => -0.5], '11'],
            [['`page_template` +' => 1], '12'],
            // before, "+ 0" did set the column to "0"
            [['page_template +' => 0], '12'],
            [['page_template -' => '0'], '12'],
        ];
        foreach ($steps as list($value, $expected)) {
            static::assertNotFalse($this->db->update($this->tableName, ['page_template' => $value], ['page_id' => $id]));

            $row = $this->db->select($this->tableName, ['page_id' => $id])->fetchArray();
            static::assertSame($expected, $row['page_template'], \print_r($value, true));
        }
    }

    /**
     * The keys of an array value can come from a request ("page_type[...]=1"), so they must never be used as SQL.
     *
     * @return array<string, array{0: array<int|string, mixed>}>
     */
    public function invalidIncrementProvider(): array
    {
        return [
            'sub-query'           => [['(SELECT 1) +' => 1]],
            'more columns'        => [['1, page_template = 2 +' => 1]],
            'comment'             => [['page_type -- ' => 1]],
            'other column'        => [['page_template +' => 1]],
            'other column, minus' => [['page_template -' => 1]],
            'operator inside'     => [['page_type + page_type' => 1]],
            'text behind'         => [['page_type + 1' => 1]],
            'two operators'       => [['page_type + -' => 1]],
            'new line'            => [["page_type +\n1" => 1]],
            'back-tick'           => [['page_type` + `page_type +' => 1]],
            'no column'           => [[' +' => 1]],
            'more than one value' => [['page_type +' => 1, 'foo' => 2]],
            'value: text'         => [['page_type +' => 'foo']],
            'value: empty string' => [['page_type +' => '']],
            'value: null'         => [['page_type +' => null]],
            'value: array'        => [['page_type +' => [1]]],
        ];
    }

    /**
     * @dataProvider invalidIncrementProvider
     *
     * @param array $value
     */
    public function testInvalidIncrementIsRejected(array $value)
    {
        $this->setUpNonVoid();

        $id = $this->db->insert($this->tableName, ['page_template' => '10', 'page_type' => '5']);
        $before = $this->db->query('SELECT * FROM ' . $this->tableName . ' ORDER BY page_id')->fetchAllArray();

        $calls = [
            'insert' => function () use ($value) {
                $this->db->insert($this->tableName, ['page_type' => $value]);
            },
            'update' => function () use ($value, $id) {
                $this->db->update($this->tableName, ['page_type' => $value], ['page_id' => $id]);
            },
        ];
        $this->assertRejected($calls);

        static::assertSame($before, $this->db->query('SELECT * FROM ' . $this->tableName . ' ORDER BY page_id')->fetchAllArray());
    }

    public function testIncrementIsRejectedInWhere()
    {
        $this->setUpNonVoid();

        $id = $this->db->insert($this->tableName, ['page_template' => '10', 'page_type' => 'foo']);
        $before = $this->db->query('SELECT * FROM ' . $this->tableName . ' ORDER BY page_id')->fetchAllArray();

        foreach (['page_type +', 'page_type -', 'page_template +', '1) OR (1 +'] as $key) {
            // "page_type" = "page_type" + 0 would be true for every text
            foreach ([0, '0', 1] as $operand) {
                $where = ['page_id' => $id, 'page_type' => [$key => $operand]];

                $this->assertRejected([
                    'select' => function () use ($where) {
                        $this->db->select($this->tableName, $where);
                    },
                    'update' => function () use ($where) {
                        $this->db->update($this->tableName, ['page_template' => '11'], $where);
                    },
                    'delete' => function () use ($where) {
                        $this->db->delete($this->tableName, $where);
                    },
                    'copyTableRow' => function () use ($where) {
                        Helper::copyTableRow($this->tableName, $where, [], ['page_id'], $this->db);
                    },
                    'phoneticSearch' => function () use ($where) {
                        Helper::phoneticSearch('foo', 'page_type', 'page_id', 'de', $this->tableName, $where, $this->db);
                    },
                ]);
            }
        }

        static::assertSame($before, $this->db->query('SELECT * FROM ' . $this->tableName . ' ORDER BY page_id')->fetchAllArray());
    }

    public function testPlusAndMinusInArrayValuesAndKeysOfOtherConnectors()
    {
        $this->setUpNonVoid();

        $id = $this->db->insert($this->tableName, ['page_template' => 'a + b', 'page_type' => 'c - d']);

        // the keys are ignored here
        foreach (
            [
                ['page_template' => 'a + b'],
                ['page_template' => ['a + b']],
                ['page_template' => ['foo' => 'a + b']],
                ['page_template IN' => ['a + b', 'foo']],
                ['page_template IN' => ['foo +' => 'a + b']],
                ['page_type NOT IN' => ['foo -' => 'bar']],
                ['page_id BETWEEN' => ['foo +' => $id, 'bar -' => $id]],
            ] as $where
        ) {
            $result = $this->db->select($this->tableName, ['page_id' => $id] + $where);
            static::assertSame(1, $result->num_rows, \print_r($where, true));
        }
    }

    public function testEmptyArrayIsRejectedInWhere()
    {
        $this->setUpNonVoid();

        $id = $this->db->insert($this->tableName, ['page_template' => '10', 'page_type' => 'foo']);
        $before = $this->db->query('SELECT * FROM ' . $this->tableName . ' ORDER BY page_id')->fetchAllArray();

        foreach (['page_type', 'page_type =', 'page_type >', 'page_type LIKE', 'page_type NOT LIKE', 'page_type OR'] as $key) {
            foreach ([['page_id' => $id, $key => []], [$key => [], 'page_id' => $id], [$key => []]] as $where) {
                $this->assertRejected(
                    [
                        'select' => function () use ($where) {
                            $this->db->select($this->tableName, $where);
                        },
                        'update' => function () use ($where) {
                            $this->db->update($this->tableName, ['page_template' => '11'], $where);
                        },
                        'delete' => function () use ($where) {
                            $this->db->delete($this->tableName, $where);
                        },
                        'copyTableRow' => function () use ($where) {
                            Helper::copyTableRow($this->tableName, $where, [], ['page_id'], $this->db);
                        },
                        'phoneticSearch' => function () use ($where) {
                            Helper::phoneticSearch('foo', 'page_type', 'page_id', 'de', $this->tableName, $where, $this->db);
                        },
                    ],
                    'Invalid empty array as value in the "WHERE"-array.'
                );
            }
        }

        // still a SQL error, but never "no condition"
        foreach (['page_type IN', 'page_type NOT IN', 'page_type BETWEEN'] as $key) {
            static::assertFalse($this->db->delete($this->tableName, ['page_id' => $id, $key => []]), $key);
        }

        static::assertSame($before, $this->db->query('SELECT * FROM ' . $this->tableName . ' ORDER BY page_id')->fetchAllArray());
    }

    public function testQueryParamsAreOnlyReplacedOnceIfTheConnectionIsLost()
    {
        $this->setUpNonVoid();

        // INFO: only one query, because "queryErrorHandling()" allows only 4 reconnects per process
        $this->killConnection();
        $id = $this->db->query(
            'INSERT INTO ' . $this->tableName . ' SET page_template = ?, page_type = :foo',
            ['one ? two :foo', 'foo' => ':foo ? three']
        );
        static::assertGreaterThan(0, $id);

        $row = $this->db->select($this->tableName, ['page_id' => $id])->fetchArray();
        static::assertSame(['one ? two :foo', ':foo ? three'], [$row['page_template'], $row['page_type']]);
    }

    /**
     * @return array<string, array{0: string, 1: array<int|string, mixed>, 2: array<string, string|null>|false}>
     */
    public function queryParamsProvider(): array
    {
        return [
            // a value is never searched for the next placeholder
            'mixed, name in the value'    => ['SELECT ? AS a, :b AS b', ['x :b', 'b' => 'y'], ['a' => 'x :b', 'b' => 'y']],
            'mixed, "?" in the value'     => ['SELECT :a AS a, ? AS b', ['a' => 'x ?', 'y ? :a'], ['a' => 'x ?', 'b' => 'y ? :a']],
            '"?" in the values'           => ['SELECT ? AS a, ? AS b', ['x ? ?', '? y'], ['a' => 'x ? ?', 'b' => '? y']],
            'names in the values'         => ['SELECT :a AS a, :b AS b', ['a' => 'x :a :b', 'b' => ':a :b'], ['a' => 'x :a :b', 'b' => ':a :b']],
            'unused name'                 => ['SELECT :a AS a, :b AS b', ['a' => 'x :b', 'foo' => '1', 'b' => 'y'], ['a' => 'x :b', 'b' => 'y']],
            'unused name at the start'    => ['SELECT :a AS a, :b AS b', ['foo' => '1', 'a' => 'x :b', 'b' => 'y'], ['a' => 'x :b', 'b' => 'y']],
            'unused name in the value'    => ['SELECT :a AS a, :b AS b', ['a' => 'x :foo', 'foo' => ':b', 'b' => 'y'], ['a' => 'x :foo', 'b' => 'y']],

            // only the name counts, not the order or the number of the parameters
            'other order'                 => ['SELECT :a AS a, :b AS b', ['b' => 'y :a', 'a' => 'x :b'], ['a' => 'x :b', 'b' => 'y :a']],
            'same name twice'             => ['SELECT :a AS a, :a AS b', ['a' => 'x :a'], ['a' => 'x :a', 'b' => 'x :a']],
            'more values than "?"'        => ['SELECT ? AS a', ['x', 'y ?'], ['a' => 'x']],
            'less values than "?"'        => ['SELECT ? AS a, ? AS b', ['x'], false],
            'missing name'                => ['SELECT :a AS a, :b AS b', ['a' => 'x'], false],

            // names
            'with ":"'                    => ['SELECT :a AS a, :b AS b', [':a' => 'x', 'b' => 'y'], ['a' => 'x', 'b' => 'y']],
            'with and without ":"'        => ['SELECT :a AS a', ['a' => 'x', ':a' => 'y'], ['a' => 'x']],
            'number'                      => ['SELECT :1 AS a, :2 AS b', [':1' => 'x', ':2' => 'y'], ['a' => 'x', 'b' => 'y']],
            'non-ASCII'                   => ['SELECT :größe AS a', ['größe' => 'x', 'gr' => 'y'], ['a' => 'x']],
            'start of another name'       => ['SELECT :id2 AS a, :id AS b', ['id' => 'x', 'id2' => 'y'], ['a' => 'y', 'b' => 'x']],
            'only the start of a name'    => ['SELECT :id2 AS a', ['id' => 'x'], false],
            'without spaces'              => ['SELECT(:a)AS a,:b`b`', ['a' => 'x', 'b' => 'y'], ['a' => 'x', 'b' => 'y']],

            // the keys can come from a request, so they must not match other parts of the SQL
            'SQL as name'                 => ['SELECT :a AS a, :b AS b', ['a AS a, ' => '1', 'a' => 'x', 'b' => 'y'], ['a' => 'x', 'b' => 'y']],
            'SQL and name as name'        => ['SELECT :a AS a, :b AS b', [':a AS a, :b' => '1', 'a' => 'x', 'b' => 'y'], ['a' => 'x', 'b' => 'y']],
            'empty name'                  => ['SELECT :a AS a', ['' => '1', ':' => '2', 'a' => 'x'], ['a' => 'x']],
            '"?" as name'                 => ['SELECT ? AS a', ['?' => '1', 'x'], ['a' => 'x']],

            // quotes and comments: a value that would end them is an error, otherwise it is inserted
            'name in quotes, too'         => ["SELECT :a AS a, ':a' AS b", ['a' => ', 1 AS c -- '], ['a' => ', 1 AS c -- ', 'b' => ':a']],
            'name in double quotes, too'  => ['SELECT :a AS a, "\":a" AS b', ['a' => 'x'], ['a' => 'x', 'b' => '":a']],
            'name in a comment, too'      => ["SELECT :a AS a /* it's * :a */, :b AS b -- :a", ['a' => '*/ x', 'b' => 'y'], ['a' => '*/ x', 'b' => 'y']],
            'name in SQL comment, too'    => ["SELECT :a AS a /*! , :a AS b */ /*!40000 , ':a' AS c */", ['a' => 'x'], ['a' => 'x', 'b' => 'x', 'c' => ':a']],
            'number in quotes'            => ["SELECT '%?%' AS a, ':b\\'' AS b, ? AS c", [5, 'x', 'b' => 1.5], ['a' => '%5%', 'b' => "1.5'", 'c' => 'x']],
            'empty string in quotes'      => ["SELECT '?' AS a", [''], ['a' => "'"]],
            'string in quotes'            => ["SELECT '?' AS a", [', 1 AS b -- '], false],
            'string in quotes, name'      => ["SELECT 'it''s \\' :a' AS a", ['a' => ', 1 AS b -- '], false],
            'string in double quotes'     => ['SELECT "?" AS a', ['" AS a, 1 AS b -- '], ['a' => '\'" AS a, 1 AS b -- \'']],
            'string in a name'            => ['SELECT 1 AS `a?`', ['x` , 1 AS b -- '], false],
            'string in a comment'         => ["SELECT /* ? */ ? AS a -- ?\n, ? AS b # ?", ['x', 'y', "z\n", 'z', "z\n"], ['a' => 'y', 'b' => 'z']],
            'end of the comment'          => ['SELECT /* ? */ 1 AS a', ['*/ 1 AS b, /*'], false],
            'end of the text, backslash'  => ["SELECT '\\:a' AS a, :b AS b", ['a' => '', 'b' => ', 1 AS c -- '], false],
            'number after "--"'           => ['SELECT CONCAT(5--?) AS a', [3], ['a' => '8']],

            // an empty array has no value, so e.g. a comment could start or end there
            'empty array'                 => ['SELECT 1 AS a WHERE 1 IN (?)', [[]], false],
            'empty array, nested'         => ['SELECT 1 AS a WHERE 1 IN (:a)', ['a' => [[]]], false],
            'empty array, start comment'  => ['SELECT 6/:a*2 AS a, :b AS b', ['a' => [], 'b' => '*/ 1 AS b -- '], false],
            'empty array, end comment'    => ['SELECT 1 AS a /* *:a/ , 1 AS b -- */', ['a' => []], false],
            'empty array, SQL comment'    => ['SELECT 1 AS a /*:a! , 1 AS b */', ['a' => []], false],
            'empty array, line comment'   => ["SELECT 3 -:a- 1\n AS a", ['a' => []], false],
            'empty array, end of quotes'  => ["SELECT '\\:a' AS a, :b AS b", ['a' => [], 'b' => ', 1 AS c -- '], false],
            'empty array, not used'       => ['SELECT :a AS a', ['a' => 'x', 'b' => []], ['a' => 'x']],

            // values
            'null, function, quote, regex' => ['SELECT :a AS a, :b AS b, ? AS c', ['a' => null, 'b' => "o'ne \\ two", '$0 \\0 ${0}'], ['a' => null, 'b' => "o'ne \\ two", 'c' => '$0 \\0 ${0}']],
            'array'                       => ['SELECT IF("y" IN (?), "yes", "no") AS a, IF("z" IN (:b), "yes", "no") AS b', [['x', 'y'], 'b' => ['x', 'y']], ['a' => 'yes', 'b' => 'no']],
        ];
    }

    /**
     * @dataProvider queryParamsProvider
     *
     * @param string      $sql
     * @param array       $params
     * @param array|false $expected
     */
    public function testQueryParams(string $sql, array $params, $expected)
    {
        $this->setUpNonVoid();
        $this->db->set_convert_null_to_empty_string(false);

        $result = $this->db->query($sql, $params);

        if ($expected === false) {
            static::assertFalse($result);

            return;
        }

        static::assertInstanceOf(Result::class, $result);
        static::assertSame($expected, $result->fetchArray());
    }

    public function testQueryParamsUseTheSameValueForTheSameName()
    {
        $this->setUpNonVoid();

        $object = new class() {
            private $counter = 0;

            public function __toString()
            {
                return 'foo' . ++$this->counter;
            }
        };

        $result = $this->db->query('SELECT :a AS a, :a AS b', ['a' => $object]);
        static::assertSame(['a' => 'foo1', 'b' => 'foo1'], $result->fetchArray());
    }

    public function testStringInQuotesIsAnErrorWithTheSqlOfTheQuery()
    {
        $this->setUpNonVoid();

        static::assertFalse($this->db->query("SELECT '?' AS a", ['foo']));
        $errors = $this->db->getErrors();
        static::assertStringContainsString("A value can not be used in quotes or in a comment, please remove the quotes.(0)  | SELECT '?' AS a", \end($errors));
    }

    public function objectWithQuotesProvider(): array
    {
        return [
            'quote at the end'        => ["foo'"],
            'quote at the start'      => ["'foo"],
            'quotes at both ends'     => ["'foo'"],
            'only a quote'            => ["'"],
            'only two quotes'         => ["''"],
            'only three quotes'       => ["'''"],
            'quotes at the end'       => ["foo''"],
            'backslash and quote'     => ["foo\\'"],
            'backslash at the end'    => ['foo\\'],
            'quote and backslash'     => ["foo'\\"],
            'double quote at the end' => ['foo"'],
            'quote in the middle'     => ["f'oo"],
            'without quotes'          => ['foo'],
            'empty'                   => [''],
        ];
    }

    /**
     * @dataProvider objectWithQuotesProvider
     *
     * @param string $string
     */
    public function testObjectWithQuotesAsValue(string $string)
    {
        $this->setUpNonVoid();

        $object = new class($string) {
            private $string;

            public function __construct(string $string)
            {
                $this->string = $string;
            }

            public function __toString()
            {
                return $this->string;
            }
        };

        // the value after the object must stay a value
        $next = ' AS b, 1 AS c -- ';

        $result = $this->db->query('SELECT ? AS a, ? AS b', [$object, $next]);
        static::assertInstanceOf(Result::class, $result);
        static::assertSame(['a' => $string, 'b' => $next], $result->fetchArray());

        $id = $this->db->insert($this->tableName, ['page_template' => $object, 'page_type' => 'bar']);
        static::assertIsInt($id);

        $result = $this->db->select($this->tableName, ['page_template' => $object, 'page_id' => $id]);
        static::assertInstanceOf(Result::class, $result);
        static::assertSame(1, $result->num_rows);
        static::assertSame($string, $result->fetchArray()['page_template']);

        $result = $this->db->select($this->tableName, ['page_template' => $object, 'page_type' => ' OR 1=1 -- ']);
        static::assertInstanceOf(Result::class, $result);
        static::assertSame(0, $result->num_rows);
    }

    private function killConnection()
    {
        $id = (int) $this->db->query('SELECT CONNECTION_ID() AS id')->fetchArray()['id'];

        $link = \mysqli_connect('localhost', 'root', '', 'mysql_test', 3306);
        \mysqli_query($link, 'KILL ' . $id);
        for ($i = 0; $i < 100; ++$i) {
            if (\mysqli_num_rows(\mysqli_query($link, 'SELECT 1 FROM information_schema.PROCESSLIST WHERE ID = ' . $id)) === 0) {
                break;
            }
            \usleep(10000);
        }
        \mysqli_close($link);

        static::assertFalse($this->db->ping());
    }

    /**
     * @param array<string, \Closure> $calls
     * @param string                  $expectedMessage
     */
    private function assertRejected(array $calls, string $expectedMessage = 'Invalid array value for the column "+" / "-" syntax.')
    {
        foreach ($calls as $name => $call) {
            $message = null;

            try {
                $call();
            } catch (\InvalidArgumentException $e) {
                $message = $e->getMessage();
            }

            static::assertNotNull($message, $name . '() did not reject the value');
            // the message does not contain the (maybe user-controlled) key
            static::assertSame($expectedMessage, $message, $name);
        }
    }

    public function testConnector()
    {
        $this->setUpNonVoid();

        $data = [
            'page_template' => '123',
        ];
        $where = [
            'page_id LIKE' => '1',
        ];

        // will return the number of effected rows
        $resultUpdate = $this->db->update($this->tableName, $data, $where);
        static::assertSame(1, $resultUpdate);

        $data = [
            'page_template' => '123',
            'page_type'     => 'öäü',
        ];

        // will return the auto-increment value of the new row
        $resultInsert = $this->db->insert($this->tableName, $data);
        static::assertGreaterThan(1, $resultInsert);

        $where = [
            'page_type ='        => 'öäü',
            'page_type NOT LIKE' => '%öäü123',
            'page_id ='          => $resultInsert,
        ];

        $data = [
            'page_template' => ['page_template +' => 1],
            'page_type'     => 'abc',
        ];

        // will return the number of effected rows
        $resultUpdate = $this->db->update($this->tableName, $data, $where);
        static::assertSame(1, $resultUpdate);

        $where = [
            'page_type ='        => 'abc',
            'page_type NOT LIKE' => '%öäü123',
            'page_id ='          => $resultInsert,
        ];

        $resultSelect = $this->db->select($this->tableName, $where);
        $resultSelectArray = $resultSelect->fetchArray();
        static::assertSame('abc', $resultSelectArray['page_type']);
        static::assertSame('124', $resultSelectArray['page_template']);

        $where = [
            'page_type ='        => 'abc',
            'page_type NOT LIKE' => '%öäü123',
            'page_id ='          => $resultInsert,
        ];

        $data = [
            'page_template' => ['page_template -' => '2'],
            'page_type'     => 'öäü',
        ];

        // will return the number of effected rows
        $resultUpdate = $this->db->update($this->tableName, $data, $where);
        static::assertSame(1, $resultUpdate);

        $where = [
            'page_type ='        => 'öäü',
            'page_type NOT LIKE' => '%öäü123',
            'page_id ='          => $resultInsert,
        ];

        $resultSelect = $this->db->select($this->tableName, $where);
        $resultSelectArray = $resultSelect->fetchArray();
        static::assertSame('öäü', $resultSelectArray['page_type']);
        static::assertSame('122', $resultSelectArray['page_template']);

        $resultSelect = $this->db->select($this->tableName, $where);
        foreach ($resultSelect->fetchYield() as $resultSelectArray) {
            static::assertSame('öäü', $resultSelectArray->page_type);
        }

        $resultSelect = $this->db->select($this->tableName, $where);
        $resultSelectArray = $resultSelect->fetchArrayy();
        static::assertSame('öäü', $resultSelectArray['page_type']);

        $resultSelect = $this->db->select($this->tableName, $where);
        $resultSelectArray = $resultSelect->fetchArrayy()->clean()->getArray();
        static::assertSame('öäü', $resultSelectArray['page_type']);

        $where = [
            'page_type ='  => 'öäü',
            'page_type <>' => 'öäü123',
            'page_id >'    => 0,
            'page_id >='   => 0,
            'page_id <'    => 1000000,
            'page_id <='   => 1000000,
            'page_id ='    => $resultInsert,
        ];

        $resultSelect = $this->db->select($this->tableName, $where);
        $resultSelectArray = $resultSelect->fetchArrayPair('page_type', 'page_type');
        static::assertSame('öäü', $resultSelectArray['öäü']);

        $where = [
            'page_type LIKE'     => 'öäü',
            'page_type NOT LIKE' => 'öäü123',
            'page_id ='          => $resultInsert,
        ];

        $resultSelect = $this->db->select($this->tableName, $where);
        $resultSelectArray = $resultSelect->fetch();
        $getDefaultResultType = $resultSelect->getDefaultResultType();
        static::assertSame('object', $getDefaultResultType);
        static::assertSame(Result::RESULT_TYPE_OBJECT, $getDefaultResultType);
        static::assertSame('öäü', $resultSelectArray->page_type);

        $resultSelect = $this->db->select($this->tableName, $where);
        $resultSelect->setDefaultResultType('array'); // switch default result-type
        $resultSelectArray = $resultSelect->fetch();
        $getDefaultResultType = $resultSelect->getDefaultResultType();
        static::assertSame('array', $getDefaultResultType);
        static::assertSame(Result::RESULT_TYPE_ARRAY, $getDefaultResultType);
        /** @noinspection OffsetOperationsInspection */
        static::assertSame('öäü', $resultSelectArray['page_type']);

        $resultSelect = $this->db->select($this->tableName, $where);
        $resultSelectArray = $resultSelect->fetchArray();
        static::assertSame('öäü', $resultSelectArray['page_type']);

        $resultSelect = $this->db->select($this->tableName, $where);
        $resultSelectArray = $resultSelect->get();
        static::assertSame('öäü', $resultSelectArray->page_type);

        $resultSelect = $this->db->select($this->tableName, $where);
        $resultSelectArray = $resultSelect->getAll();
        static::assertSame('öäü', $resultSelectArray[0]->page_type);

        $resultSelect = $this->db->select($this->tableName, $where);
        $resultSelectArray = $resultSelect->getArray();
        static::assertSame('öäü', $resultSelectArray[0]['page_type']);

        $resultSelect = $this->db->select($this->tableName, $where);
        $resultSelectArray = $resultSelect->getObject();
        static::assertSame('öäü', $resultSelectArray[0]->page_type);

        $resultSelect = $this->db->select($this->tableName, $where);
        $resultSelectTmp = $resultSelect->getColumn('page_type');
        static::assertSame('öäü', $resultSelectTmp);

        $resultSelect = $this->db->select($this->tableName, $where);
        static::assertInstanceOf('\\voku\\db\\Result', $resultSelect);
    }

    public function testConnector2()
    {
        $this->setUpNonVoid();

        // select - true
        $where = [
            'page_type ='         => 'öäü',
            'page_type NOT LIKE'  => '%öäü123',
            'page_id >='          => 0,
            'page_id NOT BETWEEN' => [
                '99997',
                '99999',
            ],
            'page_id NOT IN'      => [
                'test',
                'test123',
            ],
            'page_type IN'        => [
                'öäü',
                '123',
                'abc',
            ],
            'page_type OR'        => [
                'öäü',
                '123',
                'abc',
            ],
        ];
        $resultSelect = $this->db->select($this->tableName, $where);
        static::assertNotFalse($resultSelect, 'tested: ' . \print_r($where, true));
        static::assertTrue($resultSelect->num_rows > 0);

        // select - true
        $where = [
            'page_id BETWEEN' => [
                '0',
                '99999',
            ],

        ];
        $resultSelect = $this->db->select($this->tableName, $where);
        static::assertNotFalse($resultSelect, 'tested: ' . \print_r($where, true));
        static::assertTrue($resultSelect->num_rows > 0);

        // select - false
        $where = [
            'page_type IS NOT' => 'lall',
            'page_type IS'     => 'öäü',
        ];
        $resultSelect = $this->db->select($this->tableName, $where);
        static::assertFalse($resultSelect);
    }

    public function testDefaultResultType()
    {
        $this->setUpNonVoid();

        $data = [
            'page_template' => 'tpl_test_new8',
            'page_type'     => 'öäü',
        ];

        // will return the auto-increment value of the new row
        $resultInsert = $this->db->insert($this->tableName, $data);
        static::assertGreaterThan(1, $resultInsert);

        $resultSelect = $this->db->select($this->tableName, ['page_id' => $resultInsert]);

        // array
        $resultSelect->setDefaultResultType('array');

        $columnResult = (array) $resultSelect->fetch(true);
        static::assertSame('tpl_test_new8', $columnResult['page_template']);

        $columnResult = (array) $resultSelect->fetchAll();
        static::assertSame('tpl_test_new8', $columnResult[0]['page_template']);

        $columnResult = (array) $resultSelect->fetchAllArray();
        static::assertSame('tpl_test_new8', $columnResult[0]['page_template']);

        // object
        $resultSelect->setDefaultResultType('object');

        $columnResult = $resultSelect->fetch(true);
        static::assertSame('tpl_test_new8', $columnResult->page_template);

        $columnResult = $resultSelect->fetchAll();
        static::assertSame('tpl_test_new8', $columnResult[0]->page_template);

        $columnResult = $resultSelect->fetchAllObject();
        static::assertSame('tpl_test_new8', $columnResult[0]->page_template);
    }

    public function testEchoOnError1()
    {
        $this->setUpNonVoid();
        $db_1 = DB::getInstance('localhost', 'root', '', 'mysql_test', '', '', false, true);
        static::assertInstanceOf('\\voku\\db\\DB', $db_1);

        // insert - false
        $false = $db_1->insert($this->tableName, []);
        $this->expectOutputRegex('/(.)*Invalid data for INSERT(.)*/');
        static::assertFalse($false);
    }

    public function testEchoOnError2()
    {
        $this->setUpNonVoid();

        $db_1 = DB::getInstance('localhost', 'root', '', 'mysql_test', '', '', false, true);
        static::assertInstanceOf('\\voku\\db\\DB', $db_1);

        // sql - false
        $false = $db_1->query();
        $this->expectOutputRegex('/(.)*Can not execute an empty query(.)*/');
        static::assertFalse($false);

        // close db-connection
        static::assertTrue($this->db->isReady());
        static::assertTrue($this->db->close());
        static::assertFalse($this->db->isReady());
        static::assertFalse($this->db->close());
        static::assertFalse($this->db->isReady());

        // insert - false
        $false = $db_1->query('INSERT INTO lall SET false = 1');
        static::assertFalse($false);
    }

    public function testEchoOnError3()
    {
        $this->setUpNonVoid();
        $db_1 = DB::getInstance('localhost', 'root', '', 'mysql_test', '', '', false, true);
        static::assertInstanceOf('\\voku\\db\\DB', $db_1);

        // sql - false
        $false = $db_1->query();
        $this->expectOutputRegex('/Error:/');
        static::assertFalse($false);
    }

    public function testEchoOnError4()
    {
        $this->setUpNonVoid();

        $db_1 = DB::getInstance('localhost', 'root', '', 'mysql_test', '', '', false, true);
        static::assertInstanceOf('\\voku\\db\\DB', $db_1);

        // sql - false
        $false = $db_1->query();
        $this->expectOutputRegex('/.*SimpleDbTest::testEchoOnError4.*/');
        static::assertFalse($false);
    }

    public function testEscape()
    {
        $this->setUpNonVoid();

        $date = new DateTimeImmutable('2016-08-15 09:22:18');

        static::assertSame($date->format('Y-m-d H:i:s'), $this->db->escape($date));

        // ---

        $object = new stdClass();
        $object->bar = 'foo';

        $errorCatch = false;

        try {
            $this->db->secure($object);
        } catch (InvalidArgumentException $e) {
            $errorCatch = true;
        }
        static::assertTrue($errorCatch);

        // ---

        $object = new Arrayy(['foo', 123, 'öäü']);

        static::assertSame('foo,123,öäü', $this->db->escape($object));

        // ---

        static::assertSame('', $this->db->escape(''));

        // ---

        static::assertSame('NULL', $this->db->escape(null));

        // ---

        $testArray = [
            'NOW()'                                  => 'NOW()',
            'fooo'                                   => 'fooo',
            123                                      => 123,
            'κόσμε'                                  => 'κόσμε',
            '&lt;abcd&gt;\'$1\'(&quot;&amp;2&quot;)' => '&lt;abcd&gt;\\\'$1\\\'(&quot;&amp;2&quot;)',
            '&#246;&#228;&#252;'                     => '&#246;&#228;&#252;',
        ];

        foreach ($testArray as $before => $after) {
            static::assertSame($after, $this->db->escape($before));
        }

        static::assertSame(\array_values($testArray), $this->db->escape(\array_keys($testArray)));

        static::assertSame('NOW(),fooo,123,κόσμε,<abcd>\\\'$1\\\'(\"&2\"),öäü', $this->db->escape(\array_keys($testArray), false, true, true));
        static::assertSame('NOW(),fooo,123,κόσμε,&lt;abcd&gt;\\\'$1\\\'(&quot;&amp;2&quot;),&#246;&#228;&#252;', $this->db->escape(\array_keys($testArray), true, false, true));
        static::assertSame('NOW(),fooo,123,κόσμε,&lt;abcd&gt;\\\'$1\\\'(&quot;&amp;2&quot;),&#246;&#228;&#252;', $this->db->escape(\array_keys($testArray), false, false, true));
        static::assertSame('NOW(),fooo,123,κόσμε,<abcd>\\\'$1\\\'(\"&2\"),öäü', $this->db->escape(\array_keys($testArray), true, true, true));

        static::assertSame(
            [
                0 => 'NOW()',
                1 => 'fooo',
                2 => 123,
                3 => 'κόσμε',
                4 => '<abcd>\\\'$1\\\'(\"&2\")',
                5 => 'öäü',
            ],
            $this->db->escape(\array_keys($testArray), false, true, false)
        );
        static::assertSame(
            [
                0 => 'NOW()',
                1 => 'fooo',
                2 => 123,
                3 => 'κόσμε',
                4 => '&lt;abcd&gt;\\\'$1\\\'(&quot;&amp;2&quot;)',
                5 => '&#246;&#228;&#252;',
            ],
            $this->db->escape(\array_keys($testArray), true, false, false)
        );
        static::assertSame(
            [
                0 => 'NOW()',
                1 => 'fooo',
                2 => 123,
                3 => 'κόσμε',
                4 => '&lt;abcd&gt;\\\'$1\\\'(&quot;&amp;2&quot;)',
                5 => '&#246;&#228;&#252;',
            ],
            $this->db->escape(\array_keys($testArray), false, false, false)
        );
        static::assertSame(
            [
                0 => 'NOW()',
                1 => 'fooo',
                2 => 123,
                3 => 'κόσμε',
                4 => '<abcd>\\\'$1\\\'(\"&2\")',
                5 => 'öäü',
            ],
            $this->db->escape(\array_keys($testArray), true, true, false)
        );

        static::assertSame('NULL', $this->db->escape(\array_keys($testArray), false, true, null));
        static::assertSame('NULL', $this->db->escape(\array_keys($testArray), true, false, null));
        static::assertSame('NULL', $this->db->escape(\array_keys($testArray), false, false, null));
        static::assertSame('NULL', $this->db->escape(\array_keys($testArray), true, true, null));

        // ---

        $this->db = DB::getInstance();

        $data = [
            'page_template' => "tpl_test_'new2",
            'page_type'     => 1.1,
        ];

        $newData = (array) $this->db->escape($data);

        static::assertSame('tpl_test_\\\'new2', $newData['page_template']);
        static::assertSame(1.10000000, $newData['page_type']);

        // ---

        $data = [
            'page_template' => "tpl_test_'new2",
            'page_type'     => 1.1,
        ];

        $newData = $this->db->escape($data, true, true, true);

        static::assertSame('tpl_test_\\\'new2,1.1', $newData);

        // ---

        $data = [
            'page_template' => "tpl_test_'new2",
            'page_type'     => '0111',
        ];

        $newData = $this->db->escape($data, true, false, true);

        static::assertSame('tpl_test_\\\'new2,0111', $newData);

        // ---

        $data = [
            'page_template' => "tpl_test_'new2",
            'page_type'     => '111',
        ];

        $newData = $this->db->escape($data, true, false, true);

        static::assertSame('tpl_test_\\\'new2,111', $newData);

        // ---

        $data = [];

        $tested = $this->db->escape($data);

        static::assertSame([], $tested);

        // ---

        $data = ['foo\'', 'bar"'];

        $tested = $this->db->escape($data);

        static::assertSame(['foo\\\'', 'bar\"'], $tested);

        // ---

        $data = 123;

        $tested = $this->db->escape($data);

        static::assertSame(123, $tested);

        // ---

        $data = true;

        $tested = $this->db->escape($data);

        static::assertSame(1, $tested);

        // ---

        $data = false;

        $tested = $this->db->escape($data);

        static::assertSame(0, $tested);

        // ---

        $data = [true, false];

        $tested = $this->db->escape($data);

        static::assertSame([1, 0], $tested);

        // ---

        $data = 'http://foobar.com?test=1';

        $tested = $this->db->escape($data);

        static::assertSame('http://foobar.com?test=1', $tested);
    }

    public function testEscapeData()
    {
        $this->setUpNonVoid();

        static::assertSame('NULL', $this->db->escape(null, true));
        static::assertSame(\mysqli_real_escape_string($this->db->getLink(), "O'Toole"), $this->db->escape("O'Toole"));
        static::assertSame(\mysqli_real_escape_string($this->db->getLink(), "O'Toole"), $this->db->escape("O'Toole", true));
        static::assertSame(1, $this->db->escape(true));
        static::assertSame(0, $this->db->escape(false));
        static::assertSame(1, $this->db->escape(true, false));
        static::assertSame(0, $this->db->escape(false, false));
        static::assertSame('NOW()', $this->db->escape('NOW()'));
        static::assertSame(
            [
                \mysqli_real_escape_string($this->db->getLink(), "O'Toole"),
                1,
                'NULL',
            ],
            $this->db->escape(["O'Toole", true, null])
        );
        static::assertSame(
            [
                \mysqli_real_escape_string($this->db->getLink(), "O'Toole"),
                1,
                'NULL',
            ],
            $this->db->escape(["O'Toole", true, null], false)
        );
    }

    public function testExecSQL()
    {
        $this->setUpNonVoid();

        // execSQL - false
        $sql = 'INSERT INTO ' . $this->tableName . "
          SET
            page_template_lall = '" . $this->db->escape('tpl_test_new7') . "',
            page_type = " . $this->db->secure('öäü') . '
        ';
        $return = DB::execSQL($sql);
        static::assertFalse($return);

        // execSQL - true
        $sql = 'INSERT INTO ' . $this->tableName . "
          SET
            page_template = '" . $this->db->escape('tpl_test_new7') . "',
            page_type = " . $this->db->secure('öäü') . '
        ';
        $return = DB::execSQL($sql);
        if (method_exists($this, 'assertInternalType')) {
            static::assertInternalType('int', $return);
        } else {
            static::assertIsInt($return);
        }
        static::assertTrue($return > 0);
    }

    public function testExitOnError1()
    {
        $this->setUpNonVoid();

        $db_1 = DB::getInstance('localhost', 'root', '', 'mysql_test', '', '', true, false);
        static::assertInstanceOf('\\voku\\db\\DB', $db_1);

        // insert - false
        $pageArray = [
            'page_template' => 'tpl_new_中',
            'page_type'     => 'lall',
        ];
        $false = $db_1->insert('', $pageArray);
        static::assertFalse($false);
    }

    public function testExitOnError2()
    {
        $this->setUpNonVoid();

        $db_1 = DB::getInstance('localhost', 'root', '', 'mysql_test', '', '', true, false);
        static::assertInstanceOf('\\voku\\db\\DB', $db_1);

        // insert - false
        $false = $db_1->insert($this->tableName, []);
        static::assertFalse($false);
    }

    public function testFetchColumn()
    {
        $this->setUpNonVoid();

        $data = [
            'page_template' => 'tpl_test_new5',
            'page_type'     => 'öäü',
        ];

        // will return the auto-increment value of the new row
        $resultInsert = $this->db->insert($this->tableName, $data);
        static::assertGreaterThan(1, $resultInsert);

        $dataV2 = [
            'page_template' => 'tpl_test_new5V2',
            'page_type'     => 'öäüV2',
        ];

        // will return the auto-increment value of the new row (v2)
        $resultInsertV2 = $this->db->insert($this->tableName, $dataV2);
        static::assertGreaterThan($resultInsert, $resultInsertV2);

        // ---

        $resultSelect = $this->db->select($this->tableName, ['page_id' => $resultInsert]);

        $columnResult = $resultSelect->fetchColumn('page_template');
        static::assertSame('tpl_test_new5', $columnResult);

        $columnResult = $resultSelect->fetchColumn('page_template', false, false);
        static::assertSame('tpl_test_new5', $columnResult);

        $columnResult = $resultSelect->fetchColumn('page_template', true, true);
        static::assertSame(['tpl_test_new5'], $columnResult);

        $columnResult = $resultSelect->fetchColumn('page_template', false, true);
        static::assertSame(['tpl_test_new5'], $columnResult);

        $columnResult = $resultSelect->fetchColumn('page_template_foo');
        static::assertSame('', $columnResult);

        $columnResult = $resultSelect->fetchColumn('page_template_foo', false, false);
        static::assertSame('', $columnResult);

        $columnResult = $resultSelect->fetchColumn('page_template_foo', true, true);
        static::assertSame([], $columnResult);

        $columnResult = $resultSelect->fetchColumn('page_template_foo', false, true);
        static::assertSame([], $columnResult);

        // ---

        $resultSelect = $this->db->select($this->tableName, ['page_id AND' => [$resultInsert, $resultInsert]]);

        $columnResult = $resultSelect->fetchColumn('page_template');
        static::assertSame('tpl_test_new5', $columnResult);

        $columnResult = $resultSelect->fetchColumn('page_template', false, false);
        static::assertSame('tpl_test_new5', $columnResult);

        $columnResult = $resultSelect->fetchColumn('page_template', true, true);
        static::assertSame(['tpl_test_new5'], $columnResult);

        $columnResult = $resultSelect->fetchColumn('page_template', false, true);
        static::assertSame(['tpl_test_new5'], $columnResult);

        $columnResult = $resultSelect->fetchColumn('page_template', true, false);
        static::assertSame('tpl_test_new5', $columnResult);

        // ---

        $resultSelect = $this->db->select($this->tableName, ['page_id OR' => [$resultInsert, $resultInsertV2]]);

        $columnResult = $resultSelect->fetchColumn('page_template');
        static::assertSame('tpl_test_new5V2', $columnResult);

        $columnResult = $resultSelect->fetchColumn('page_template', false, false);
        static::assertSame('tpl_test_new5V2', $columnResult);

        $columnResult = $resultSelect->fetchColumn('page_template', true, true);
        static::assertSame(['tpl_test_new5', 'tpl_test_new5V2'], $columnResult);

        $columnResult = $resultSelect->fetchColumn('page_template', true, false);
        static::assertSame('tpl_test_new5V2', $columnResult);

        $columnResult = $resultSelect->fetchColumn('page_template', false, true);
        static::assertSame(['tpl_test_new5', 'tpl_test_new5V2'], $columnResult);

        // ---

        $columnResult = $resultSelect->fetchColumn('page_template_foo');
        static::assertSame('', $columnResult);

        $columnResult = $resultSelect->fetchColumn('page_template_foo', false, false);
        static::assertSame('', $columnResult);

        $columnResult = $resultSelect->fetchColumn('page_template_foo', true, true);
        static::assertSame([], $columnResult);

        $columnResult = $resultSelect->fetchColumn('page_template_foo', false, true);
        static::assertSame([], $columnResult);

        $columnResult = $resultSelect->fetchColumn('page_template_foo', true, false);
        static::assertSame('', $columnResult);

        // ---

        $columnResult = $resultSelect->fetchAllColumn('page_template', false);
        static::assertSame(['tpl_test_new5', 'tpl_test_new5V2'], $columnResult);

        $columnResult = $resultSelect->fetchAllColumn('page_template', true);
        static::assertSame(['tpl_test_new5', 'tpl_test_new5V2'], $columnResult);

        $columnResult = $resultSelect->fetchAllColumn('page_template', true);
        static::assertSame(['tpl_test_new5', 'tpl_test_new5V2'], $columnResult);
    }

    public function testFetchObject()
    {
        $this->setUpNonVoid();

        $data = [
            'page_template' => 'tpl_test_new7',
            'page_type'     => 'öäü',
        ];

        // will return the auto-increment value of the new row
        $resultInsert = $this->db->insert($this->tableName, $data);
        static::assertGreaterThan(1, $resultInsert);

        $resultSelect = $this->db->select($this->tableName, ['page_id' => $resultInsert]);
        $columnResult = $resultSelect->fetchObject();
        static::assertSame('tpl_test_new7', $columnResult->page_template);
    }

    public function testFormatQuery()
    {
        $this->setUpNonVoid();

        $result = $this->invokeMethod(
            $this->db,
            '_parseQueryParams',
            [
                'SELECT * FROM post WHERE id = :id',
                ['id' => 1],
            ]
        );
        static::assertSame(
            'SELECT * FROM post WHERE id = 1',
            $result['sql']
        );
        static::assertSame(
            [],
            $result['params']
        );

        $result = $this->invokeMethod(
            $this->db,
            '_parseQueryParams',
            [
                'SELECT * FROM post WHERE id=:id',
                ['id' => 1],
            ]
        );
        static::assertSame(
            'SELECT * FROM post WHERE id=1',
            $result['sql']
        );
        static::assertSame(
            [],
            $result['params']
        );

        $result = $this->invokeMethod(
            $this->db,
            '_parseQueryParams',
            [
                'SELECT * FROM post WHERE id = ' . "\n" . '  :id;',
                ['id' => 1],
            ]
        );
        static::assertSame(
            'SELECT * FROM post WHERE id = ' . "\n" . '  1;',
            $result['sql']
        );
        static::assertSame(
            [],
            $result['params']
        );

        $result = $this->invokeMethod(
            $this->db,
            '_parseQueryParams',
            [
                'SELECT * FROM post WHERE id = ' . "\n" . '  :id;',
                ['id' => 1, 'foo' => 'bar'],
            ]
        );
        static::assertSame(
            'SELECT * FROM post WHERE id = ' . "\n" . '  1;',
            $result['sql']
        );
        static::assertSame(
            ['foo' => 'bar'],
            $result['params']
        );
    }

    public function testGetAllTables()
    {
        $this->setUpNonVoid();

        $tableArray = $this->db->getAllTables();

        $return = false;
        foreach ($tableArray as $table) {
            assert($table instanceof \Arrayy\Arrayy);

            if ($table->contains($this->tableName)) {
                $return = true;

                break;
            }
        }

        static::assertTrue($return);
    }

    public function testRollback()
    {
        $this->setUpNonVoid();

        // start - test a transaction
        $this->db->beginTransaction();

        $data = [
            'page_template' => 'tpl_test_new4',
            'page_type'     => 'öäü',
        ];

        // will return the auto-increment value of the new row
        $resultInsert = $this->db->insert($this->tableName, $data);
        static::assertGreaterThan(1, $resultInsert);

        $data = [
            'page_type' => 'lall',
        ];
        $where = [
            'page_id' => $resultInsert,
        ];
        $this->db->update($this->tableName, $data, $where);

        $data = [
            'page_type' => 'lall',
            'page_lall' => 'öäü',
            // this will produce a mysql-error and a mysqli-rollback
        ];
        $where = [
            'page_id' => $resultInsert,
        ];
        $this->db->update($this->tableName, $data, $where);

        // end - test a transaction, with a rollback!
        $this->db->rollback();

        $where = [
            'page_id' => $resultInsert,
        ];
        $resultSelect = $this->db->select($this->tableName, $where);
        static::assertSame(0, $resultSelect->num_rows);
    }

    /**
     * @depends testRollback
     */
    public function testGetErrors()
    {
        $this->setUpNonVoid();

        // INFO: run all previous tests and generate some errors

        $error = $this->db->lastError();

        if (method_exists($this, 'assertInternalType')) {
            static::assertInternalType('string', $error);
        } else {
            static::assertIsString($error);
        }
        if (method_exists($this, 'assertStringContainsString')) {
            static::assertStringContainsString('Unknown column \'page_lall\' in \'field list', $error);
            static::assertStringContainsString('SimpleDbTest::testRollback', $error);
        } else {
            static::assertContains('Unknown column \'page_lall\' in \'field list', $error);
            static::assertContains('SimpleDbTest::testRollback', $error);
        }

        $errors = $this->db->getErrors();
        if (method_exists($this, 'assertInternalType')) {
            static::assertInternalType('array', $errors);
        } else {
            static::assertIsArray($errors);
        }
        if (method_exists($this, 'assertStringContainsString')) {
            static::assertStringContainsString('Unknown column \'page_lall\' in \'field list', $errors[0]);
        } else {
            static::assertContains('Unknown column \'page_lall\' in \'field list', $errors[0]);
        }
    }

    public function testGetFalseInstanceV1()
    {
        $this->setUpNonVoid();

        $this->expectException(\Exception::class);
        $this->expectExceptionMessage('Error connecting to mysql server: Access denied for user \'root\'@\'localhost\' (using password: YES)');

        DB::getInstance('localhost', 'root', 'test', 'mysql_test', '', '', false, false);
    }

    public function testGetFalseInstanceV2()
    {
        $this->setUpNonVoid();

        $this->expectException(\Exception::class);
        if (method_exists($this, 'expectExceptionMessageMatches')) {
            $this->expectExceptionMessageMatches('#Error connecting to mysql server:.*#');
        } else {
            $this->expectExceptionMessageRegExp('#Error connecting to mysql server:.*#');
        }

        DB::getInstance('localhost_lall', 'root123', '', 'mysql_test', '', '', true, false);
    }

    public function testGetFalseInstanceV3()
    {
        $this->setUpNonVoid();

        $this->expectException(\Exception::class);
        if (method_exists($this, 'expectExceptionMessageMatches')) {
            $this->expectExceptionMessageMatches('#Error connecting to mysql server: Unknown database \'mysql_test_foo\'#');
        } else {
            $this->expectExceptionMessageRegExp('#Error connecting to mysql server: Unknown database \'mysql_test_foo\'#');
        }

        DB::getInstance('localhost', 'root', '', 'mysql_test_foo', null, '', true, false);
    }

    public function testGetInstance()
    {
        $this->setUpNonVoid();

        $db_1 = DB::getInstance('localhost', 'root', '', 'mysql_test', '', '', false, false);
        static::assertInstanceOf('\\voku\\db\\DB', $db_1);

        $db_2 = DB::getInstance('localhost', 'root', '', 'mysql_test', '', '', true, false);
        static::assertInstanceOf('\\voku\\db\\DB', $db_2);

        $db_3 = DB::getInstance('localhost', 'root', '', 'mysql_test', null, '', true, false);
        static::assertInstanceOf('\\voku\\db\\DB', $db_3);

        $db_4 = DB::getInstance();
        static::assertInstanceOf('\\voku\\db\\DB', $db_4);
        $db_4_serial = \serialize($db_4);
        unset($db_4);
        $db_4 = \unserialize($db_4_serial);
        static::assertInstanceOf('\\voku\\db\\DB', $db_4);

        $true = $this->db->connect();
        static::assertTrue($true);

        $true = $this->db->connect();
        static::assertTrue($true);

        $true = $this->db->reconnect(false);
        static::assertTrue($true);

        $true = $this->db->reconnect(true);
        static::assertTrue($true);
    }

    public function testGetInstanceDatabaseException()
    {
        $this->setUpNonVoid();

        $this->expectException(\Exception::class);
        $this->expectExceptionMessage('no-sql-database');

        DB::getInstance('localhost', 'root', '', '', 3306, 'utf8', false, false);
    }

    public function testGetInstanceHostnameException()
    {
        $this->setUpNonVoid();

        $this->expectException(\Exception::class);
        $this->expectExceptionMessage('no-sql-hostname');

        DB::getInstance('', 'root', '', 'mysql_test', 3306, 'utf8', false, false);
    }

    public function testGetInstanceUsernameException()
    {
        $this->setUpNonVoid();

        $this->expectException(\Exception::class);
        $this->expectExceptionMessage('no-sql-username');

        DB::getInstance('localhost', '', '', 'mysql_test', 3306, 'utf8', false, false);
    }

    public function testInsertAndSelectOnlyUtf84mbV1()
    {
        $this->setUpNonVoid();

        $html = UTF8::clean(\file_get_contents(__DIR__ . '/fixtures/sample-html.txt'), true, true, true);

        // insert - true
        $pageArray = [
            'page_template' => $html,
            'page_type'     => 'lallll',
        ];
        $tmpId = $this->db->insert($this->tableName, $pageArray);
        static::assertTrue($tmpId > 0);

        // select - true
        $this->db->select($this->tableName, 'page_id = ' . (int) $tmpId);
    }

    public function testInsertAndSelectOnlyUtf84mbV2()
    {
        $this->setUpNonVoid();

        $html = UTF8::clean(\file_get_contents(__DIR__ . '/fixtures/sample-html.txt'), true, true, true);

        // insert - true
        $pageArray = [
            'page_template' => $html,
            'page_type'     => 'lallll',
        ];
        $tmpId = $this->db->insert($this->tableName, $pageArray);
        static::assertTrue($tmpId > 0);

        // select - true
        $result = $this->db->select($this->tableName, 'page_id = ' . (int) $tmpId);
        $result->fetchArray();
    }

    public function testInsertAndSelectOnlyUtf84mbV3()
    {
        $this->setUpNonVoid();

        $html = UTF8::clean(\file_get_contents(__DIR__ . '/fixtures/sample-html.txt'), true, true, true);

        // insert - true
        $pageArray = [
            'page_template' => $html,
            'page_type'     => 'lallll',
        ];
        $tmpId = $this->db->insert($this->tableName, $pageArray);
        static::assertTrue($tmpId > 0);

        // select - true
        $result = $this->db->select($this->tableName, 'page_id = ' . (int) $tmpId);
        $tmpPage = $result->fetchArray();
        static::assertSame('<li><a href="/">鼦վͼ</a></li>' . "\n", $tmpPage['page_template']);
    }

    public function testInsertBugPregReplace()
    {
        $this->setUpNonVoid();

        // insert - true
        $pageArray = [
            'page_template' => '$2y$10$HURk5OhFbsJV5GmLHtBgKeD1Ul86Saa4YnWE4vhlc79kWlCpeiHBC',
            'page_type'     => 'lall',
        ];
        $tmpId = $this->db->insert($this->tableName, $pageArray);
        static::assertTrue($tmpId > 0);

        // select - true
        $result = $this->db->select($this->tableName, 'page_id = ' . (int) $tmpId);
        $tmpPage = $result->fetchObject();
        static::assertSame('$2y$10$HURk5OhFbsJV5GmLHtBgKeD1Ul86Saa4YnWE4vhlc79kWlCpeiHBC', $tmpPage->page_template);

        // select - true
        foreach ($result as $resultItem) {
            static::assertSame('$2y$10$HURk5OhFbsJV5GmLHtBgKeD1Ul86Saa4YnWE4vhlc79kWlCpeiHBC', $resultItem['page_template']);
        }

        $tmpPage = $result->fetchObject('', null, true);
        static::assertSame('$2y$10$HURk5OhFbsJV5GmLHtBgKeD1Ul86Saa4YnWE4vhlc79kWlCpeiHBC', $tmpPage->page_template);

        // --

        $sql = 'INSERT INTO ' . $this->tableName . '
      SET
        page_template = ?,
        page_type = ?
    ';
        $tmpId = $this->db->query(
            $sql,
            [
                '$2y$10$HURk5OhFbsJV5G?mLHtBgKeD1Ul86Saa4YnWE4vhlc79kWlCpeiHBC',
                '$0y$10$HURk5OhFbsJV5GmLHtBgKeD1Ul86Saa4YnWE4v?hlc79kWlCpeiHBC$',
            ]
        );

        // select - true
        $result = $this->db->select($this->tableName, 'page_id = ' . (int) $tmpId);
        $tmpPage = $result->fetchObject();
        static::assertSame('$2y$10$HURk5OhFbsJV5G?mLHtBgKeD1Ul86Saa4YnWE4vhlc79kWlCpeiHBC', $tmpPage->page_template);
        static::assertSame('$0y$10$HURk5OhFbsJV5GmLHtBgKeD1Ul86Saa4YnWE4v?hlc79kWlCpeiHBC$', $tmpPage->page_type);
    }

    public function testInsertOnlyAndSimple()
    {
        $this->setUpNonVoid();

        // insert - true
        $pageArray = [
            'page_template' => '<p>foo</p>',
            'page_type'     => 'lallll',
        ];
        $tmpId = $this->db->insert($this->tableName, $pageArray);
        static::assertTrue($tmpId > 0);
    }

    public function testInsertOnlyViaGetContent()
    {
        $this->setUpNonVoid();

        $html = \file_get_contents(__DIR__ . '/fixtures/sample-simple-html.txt');

        // insert - true
        $pageArray = [
            'page_template' => $html,
            'page_type'     => 'lallll',
        ];
        $tmpId = $this->db->insert($this->tableName, $pageArray);
        static::assertTrue($tmpId > 0);
    }

    public function testInsertUtf84mb()
    {
        $this->setUpNonVoid();

        $html = UTF8::clean(\file_get_contents(__DIR__ . '/fixtures/sample-html.txt'), true, true, true);

        // insert - true
        $pageArray = [
            'page_template' => $html,
            'page_type'     => 'lall',
        ];
        $tmpId = $this->db->insert($this->tableName, $pageArray);
        static::assertTrue($tmpId > 0);

        // select - true
        $result = $this->db->select($this->tableName, 'page_id = ' . (int) $tmpId);
        $tmpPage = $result->fetchObject();
        static::assertSame('<li><a href="/">鼦վͼ</a></li>' . "\n", $tmpPage->page_template);
    }

    public function testInstanceOf()
    {
        $this->setUpNonVoid();

        static::assertInstanceOf('voku\db\DB', DB::getInstance());
    }

    public function testInvoke()
    {
        $this->setUpNonVoid();

        $db = $this->db;
        static::assertInstanceOf('\\voku\\db\\DB', $db());
        static::assertInstanceOf('\\voku\\db\\Result', $db('SELECT * FROM ' . $this->tableName));
    }

    public function testIsEmpty()
    {
        $this->setUpNonVoid();

        $data = [
            'page_template' => 'tpl_test_new5',
            'page_type'     => 'öäü',
        ];

        // will return the auto-increment value of the new row
        $resultInsert = $this->db->insert($this->tableName, $data);
        static::assertGreaterThan(1, $resultInsert);

        $resultSelect = $this->db->select($this->tableName, ['page_id' => $resultInsert]);
        static::assertFalse($resultSelect->is_empty());

        $resultSelect = $this->db->select($this->tableName, ['page_id' => 999999]);
        static::assertTrue($resultSelect->is_empty());
    }

    public function testJson()
    {
        $this->setUpNonVoid();

        $data = [
            'page_template' => 'tpl_test_new6',
            'page_type'     => 'öäü',
        ];

        // will return the auto-increment value of the new row
        $resultInsert = $this->db->insert($this->tableName, $data);
        static::assertGreaterThan(1, $resultInsert);

        $resultSelect = $this->db->select($this->tableName, ['page_id' => $resultInsert]);
        $columnResult = $resultSelect->json();
        $columnResultDecode = \json_decode($columnResult, true);
        static::assertSame('tpl_test_new6', $columnResultDecode[0]['page_template']);
    }

    public function testLogQuery()
    {
        $this->setUpNonVoid();

        $this->setUpNonVoid();
        $db_1 = DB::getInstance('localhost', 'root', '', 'mysql_test', '', '', false, true, '', 'debug');
        static::assertInstanceOf('\\voku\\db\\DB', $db_1);

        // sql - true
        $pageArray = [
            'page_template' => 'tpl_new_中',
            'page_type'     => 'lall',
        ];
        $tmpId = $db_1->insert($this->tableName, $pageArray);
        static::assertTrue($tmpId > 0);

        // sql - true v2
        $pageArray = [
            'page_template' => 'this_is_a_new_test',
            'page_type'     => 'fooooo',
        ];
        $tmpId = $db_1->insert($this->tableName, $pageArray);
        static::assertTrue($tmpId > 0);

        // update - true (affected_rows === 1)
        $pageArray = [
            'page_template' => 'this_is_a_new_test__update',
        ];
        $affected_rows = $this->db->update($this->tableName, $pageArray, 'page_id = ' . (int) $tmpId);
        static::assertSame(1, $affected_rows);

        // update - true (affected_rows === 0)
        $pageArray = [
            'page_template' => 'this_is_a_new_test__update',
        ];
        $affected_rows = $this->db->update($this->tableName, $pageArray, 'page_id = -1');
        static::assertSame(0, $affected_rows);

        // update - false
        $false = $this->db->update($this->tableName, [], 'page_id = ' . (int) $tmpId);
        static::assertFalse($false);
    }

    public function testMultiQuery()
    {
        $this->setUpNonVoid();

        $sql = '
        INSERT INTO ' . $this->tableName . "
          SET
            page_template = 'lall1',
            page_type = 'test1';
        INSERT INTO " . $this->tableName . "
          SET
            page_template = 'lall2',
            page_type = 'test2';
        INSERT INTO " . $this->tableName . "
          SET
            page_template = 'lall3',
            page_type = 'test3';
        ";
        // multi_query - true
        $result = $this->db->multi_query($sql);
        static::assertTrue($result);

        $sql = '
        SELECT * FROM ' . $this->tableName . ';
        SELECT * FROM ' . $this->tableName . ';
        ';
        // multi_query - true
        $result = $this->db->multi_query($sql);

        if (method_exists($this, 'assertInternalType')) {
            static::assertInternalType('array', $result);
        } else {
            static::assertIsArray($result);
        }
        /** @noinspection ForeachSourceInspection */
        foreach ($result as $resultForEach) {
            /* @var $resultForEach Result */
            $tmpArray = $resultForEach->fetchArray();

            if (method_exists($this, 'assertInternalType')) {
                static::assertInternalType('array', $tmpArray);
            } else {
                static::assertIsArray($tmpArray);
            }
            static::assertTrue(\count($tmpArray) > 0);
        }

        // multi_query - false
        $false = $this->db->multi_query('');
        static::assertFalse($false);

        // multi_query - false
        $sql = '
        INSERT INTO ' . $this->tableName . "
          SET
            page_template_no = 'lall1',
            page_type = 'test1';
        INSERT INTO " . $this->tableName . "
          SET
            page_template = 'lall2',
            page_type = 'test2';
        INSERT INTO " . $this->tableName . "
          SET
            page_template = 'lall3',
            page_type = 'test3';
        ";
        // multi_query - true
        $result = $this->db->multi_query($sql);
        static::assertFalse($result);
    }

    public function testNumRows()
    {
        $this->setUpNonVoid();

        $sql = 'SELECT * FROM ' . $this->db->escape($this->tableName) . '
          WHERE page_id = 1
        ';
        $num_rows = $this->db->num_rows($sql);
        static::assertSame(1, $num_rows);

        // ---------

        $sql = 'SELECT * FROM ' . $this->db->escape($this->tableName) . '
          WHERE page_id = -1
        ';
        $num_rows = $this->db->num_rows($sql);
        static::assertSame(0, $num_rows);
    }

    public function testPing()
    {
        $this->setUpNonVoid();

        $ping = $this->db->ping();
        static::assertTrue($ping);
    }

    public function testQry()
    {
        $this->setUpNonVoid();

        $sql = 'UPDATE ' . $this->db->escape($this->tableName) . "
          SET
            page_template = '?'
          WHERE page_id = ?
        ";
        /** @noinspection StaticInvocationViaThisInspection */
        /** @noinspection PhpStaticAsDynamicMethodCallInspection */
        $result = $this->db->qry($sql, 'tpl_test_?', 1);
        static::assertSame(1, $result);

        $sql = 'SELECT * FROM ' . $this->db->escape($this->tableName) . '
          WHERE page_id = 1
        ';
        /** @noinspection StaticInvocationViaThisInspection */
        /** @noinspection PhpStaticAsDynamicMethodCallInspection */
        $result = $this->db->qry($sql);
        static::assertSame('tpl_test_?', $result[0]['page_template']);

        $sql = 'SELECT * FROM ' . $this->db->escape($this->tableName) . '
          WHERE page_id_lall = 1
        ';
        /** @noinspection StaticInvocationViaThisInspection */
        /** @noinspection PhpStaticAsDynamicMethodCallInspection */
        $result = $this->db->qry($sql);
        static::assertFalse($result);
    }

    public function testQuery()
    {
        $this->setUpNonVoid();

        //
        // query - true
        //
        $sql = 'INSERT INTO ' . $this->tableName . '
          SET
            page_template = ?,
            page_type = ?
        ';
        $return = $this->db->query(
            $sql,
            [
                1.1,
                1,
            ]
        );
        static::assertTrue($return > 1, \print_r($return, true));

        //
        // query - true
        //
        $sql = 'INSERT INTO ' . $this->tableName . '
          SET
            page_template = :foo,
            page_type = ?
        ';
        $return = $this->db->query(
            $sql,
            [
                'foo' => 1.1,
                1,
            ]
        );
        static::assertTrue($return > 1, \print_r($return, true));

        //
        // query - true
        //
        $sql = 'INSERT INTO ' . $this->tableName . '
          SET
            page_template = :page_template,
            page_type = :page_type
        ';
        $return = $this->db->query(
            $sql,
            [
                'page_template' => 1.1,
                'page_type'     => 1,
            ]
        );
        static::assertTrue($return > 1, \print_r($return, true));

        //
        // query + UTF-8 - true
        //
        $sql = 'INSERT INTO ' . $this->tableName . '
          SET
            page_template = :page_template,
            page_type = :page_type
        ';
        $return = $this->db->query(
            $sql,
            [
                'page_template' => 'Iñtërnâtiônàlizætiøn',
                'page_type'     => '中文空白-ÖÄÜ-中文空白',
            ]
        );
        static::assertTrue($return > 1, \print_r($return, true));

        //
        // query - true (with empty array)
        //
        $sql = 'INSERT INTO ' . $this->tableName . "
          SET
            page_template = '1.1',
            page_type = '1'
        ";
        $return = $this->db->query(
            $sql,
            []
        );
        static::assertTrue($return > 1);

        //
        // query - true
        //
        $sql = 'INSERT INTO ' . $this->tableName . '
          SET
            page_template = ?,
            page_type = ?
        ';
        $tmpDate = new DateTimeImmutable();
        $tmpId = $this->db->query(
            $sql,
            [
                'dateTest',
                $tmpDate,
            ]
        );
        static::assertTrue($tmpId > 1);
        //
        // select - true
        //
        $result = $this->db->select($this->tableName, 'page_id = ' . (int) $tmpId);
        $tmpPage = $result->fetchObject();
        static::assertSame($tmpDate->format('Y-m-d H:i:s'), $tmpPage->page_type);
        static::assertSame('dateTest', $tmpPage->page_template);

        //
        // query - true
        //
        $sql = 'INSERT INTO ' . $this->tableName . '
          SET
            page_template = :page_template,
            page_type = :page_type
        ';
        $tmpDate = new DateTimeImmutable();
        $tmpId = $this->db->query(
            $sql,
            [
                'page_template' => 'dateTest',
                'page_type'     => $tmpDate,
            ]
        );
        static::assertTrue($tmpId > 1);
        //
        // select - true
        //
        $result = $this->db->select($this->tableName, 'page_id = ' . (int) $tmpId);
        $tmpPage = $result->fetchObject();
        static::assertSame($tmpDate->format('Y-m-d H:i:s'), $tmpPage->page_type);
        static::assertSame('dateTest', $tmpPage->page_template);

        //
        // query - true
        //
        $sql = 'INSERT INTO ' . $this->tableName . '
          SET
            page_template = ?,
            page_type = :page_type
        ';
        $tmpDate = new DateTimeImmutable();
        $tmpId = $this->db->query(
            $sql,
            [
                0           => 'dateTest',
                'page_type' => $tmpDate,
            ]
        );
        static::assertTrue($tmpId > 1);
        //
        // select - true
        //
        $result = $this->db->select($this->tableName, 'page_id = ' . (int) $tmpId);
        $tmpPage = $result->fetchObject();
        static::assertSame($tmpDate->format('Y-m-d H:i:s'), $tmpPage->page_type);
        static::assertSame('dateTest', $tmpPage->page_template);

        //
        // query - true
        //
        $sql = 'INSERT INTO ' . $this->tableName . '
          SET
            page_template = :page_template,
            page_type = :page_type
        ';
        $tmpDate = new DateTimeImmutable();
        $tmpId = $this->db->query(
            $sql,
            [
                'page_template' => ':page_type',
                'page_type'     => $tmpDate,
            ]
        );
        static::assertTrue($tmpId > 1);
        //
        // select - true
        //
        $result = $this->db->select($this->tableName, 'page_id = ' . (int) $tmpId);
        $tmpPage = $result->fetchObject();
        static::assertSame($tmpDate->format('Y-m-d H:i:s'), $tmpPage->page_type);
        static::assertSame(':page_type', $tmpPage->page_template);

        //
        // query - true (with '?' in the string)
        //
        $sql = 'INSERT INTO ' . $this->tableName . '
          SET
            page_template = ?,
            page_type = ?
        ';
        $tmpId = $this->db->query(
            $sql,
            [
                'http://foo.com/?foo=1',
                'foo\'bar',
            ]
        );
        static::assertTrue($tmpId > 1);
        // select - true
        $result = $this->db->select($this->tableName, 'page_id = ' . (int) $tmpId);
        $tmpPage = $result->fetchObject();
        static::assertSame('http://foo.com/?foo=1', $tmpPage->page_template);
        static::assertSame('foo\'bar', $tmpPage->page_type);

        //
        // query - true (with '?' in the string)
        //
        $sql = 'INSERT INTO ' . $this->tableName . '
          SET
            page_template = :page_template,
            page_type = :page_type
        ';
        $tmpId = $this->db->query(
            $sql,
            [
                'page_template' => 'http://foo.com/?foo=1',
                'page_type'     => 'foo\'bar',
            ]
        );
        static::assertTrue($tmpId > 1);
        // select - true
        $result = $this->db->select($this->tableName, 'page_id = ' . (int) $tmpId);
        $tmpPage = $result->fetchObject();
        static::assertSame('http://foo.com/?foo=1', $tmpPage->page_template);
        static::assertSame('foo\'bar', $tmpPage->page_type);

        //
        // query - ok
        //
        $sql = 'INSERT INTO ' . $this->tableName . '
          SET
            page_template = ?,
            page_type = ?
        ';
        $return = $this->db->query(
            $sql,
            [
                true,
                ['test'],
            ]
        );
        static::assertTrue($return > 0);

        //
        // query - false
        //
        $sql = 'INSERT INTO ' . $this->tableName . '
          SET
            page_template_lall = ?,
            page_type = ?
        ';
        $return = $this->db->query(
            $sql,
            [
                'tpl_test_new15',
                1,
            ]
        );
        static::assertFalse($return);

        //
        // query - false
        //
        $return = $this->db->query(
            '',
            [
                'tpl_test_new15',
                1,
            ]
        );
        static::assertFalse($return);
    }

    public function testNumbersAndBooleansAreComparedAsTextInTheWhereArray()
    {
        $this->setUpNonVoid();

        $where = [
            ['token' => 0],
            ['token' => false],
            ['token' => 5],
            ['token' => 5.0],
            ['token IN' => [0, false]],
            ['token IN' => [[0], 5]],
            ['token' => [0]],
            ['token OR' => [0, 5]],
            ['token' => 'abc', 'secret' => 0],
        ];

        static::assertNotFalse($this->db->query('CREATE TEMPORARY TABLE test_compare (
            id INT NOT NULL,
            token VARCHAR(40) NOT NULL,
            secret VARCHAR(40) NOT NULL,
            price DECIMAL(10,2) NOT NULL,
            size DOUBLE NOT NULL,
            is_active BIT(1) NOT NULL
        )'));

        try {
            static::assertNotFalse($this->db->query("INSERT INTO test_compare VALUES
                (1, 'abc', 'xyz', 1.50, 0.25, b'1'),
                (2, '5xyz', 'def', 2, -3, b'0'),
                (3, '7', '0', 0, 0, b'0')
            "));

            $ids = function (array $where): array {
                $result = $this->db->select('test_compare', $where);
                static::assertInstanceOf(Result::class, $result);

                return \array_map('intval', $result->fetchAllColumn('id'));
            };

            // a number or boolean does not match a text that is only the same as number
            foreach ($where as $whereArray) {
                static::assertSame([], $ids($whereArray), \print_r($whereArray, true));
                static::assertSame(0, $this->db->delete('test_compare', $whereArray), \print_r($whereArray, true));
                static::assertSame(0, $this->db->update('test_compare', ['id' => 99], $whereArray), \print_r($whereArray, true));
            }
            static::assertSame([1, 2, 3], $ids(['token <>' => 0]));
            static::assertSame([1, 2, 3], $ids(['token NOT IN' => [0, 5]]));

            // the same text
            static::assertSame([3], $ids(['token' => 7]));
            static::assertSame([1, 2], $ids(['token <>' => 7]));
            static::assertSame([3], $ids(['secret' => false]));

            // number columns
            static::assertSame([2], $ids(['id' => 2]));
            static::assertSame([2], $ids(['id' => 2.0]));
            static::assertSame([1], $ids(['id' => true]));
            static::assertSame([1, 3], $ids(['id IN' => [1, 3]]));
            static::assertSame([2], $ids(['id NOT IN' => [1, 3]]));
            static::assertSame([1], $ids(['price' => 1.5]));
            static::assertSame([2], $ids(['price' => 2]));
            static::assertSame([1], $ids(['size' => 0.25]));
            static::assertSame([2], $ids(['size' => -3]));
            static::assertSame([1], $ids(['is_active' => 1]));
            static::assertSame([1], $ids(['is_active' => true]));
            static::assertSame([2, 3], $ids(['is_active' => false]));
            static::assertSame([2, 3], $ids(['id >' => 1]));
            static::assertSame([1, 2], $ids(['id BETWEEN' => [1, 2]]));

            // as text these numbers would be 0
            foreach ([\INF, -\INF, \NAN] as $notFinite) {
                foreach ([['size' => $notFinite], ['size <>' => $notFinite], ['size IN' => [$notFinite]]] as $whereArray) {
                    try {
                        $this->db->delete('test_compare', $whereArray);
                        static::fail('This number can not be compared.');
                    } catch (\InvalidArgumentException $e) {
                        static::assertSame('An infinite number or "NAN" can not be compared.', $e->getMessage());
                    }
                }
            }
            static::assertSame([1, 2, 3], $ids(['id >' => 0]));

            // the new values of an "UPDATE" are still numbers, e.g. "'1'" is too long for a "BIT(1)"-column
            static::assertSame(1, $this->db->update('test_compare', ['is_active' => 1], ['id' => 2]));
            static::assertSame(1, $this->db->update('test_compare', ['is_active' => true, 'price' => 3.5], ['id' => 3]));
            static::assertSame([1, 2, 3], $ids(['is_active' => true]));
        } finally {
            $this->db->query('DROP TEMPORARY TABLE test_compare');
        }

        static::assertSame(' `a` = 1 ' . "\n" . ' , `b` = 1.5 ' . "\n", \preg_replace('/ {2,}/', ' ', $this->db->_parseArrayPair(['a' => true, 'b' => 1.5])));
        static::assertSame(" `a` = '1' \n AND `b` = '1.5' \n", \preg_replace('/ {2,}/', ' ', $this->db->_parseArrayPair(['a' => true, 'b' => 1.5], 'AND')));
    }

    public function testLargeNumbersInTheWhereArrayDoNotMatchTheirNeighbours()
    {
        $this->setUpNonVoid();

        // these numbers are the same as "DOUBLE"
        $first = 9007199254740992;
        $second = 9007199254740993;

        foreach (['DECIMAL(30,0) NOT NULL', 'BIGINT NOT NULL', 'BIGINT NOT NULL, KEY (number)'] as $type) {
            static::assertNotFalse($this->db->query('CREATE TEMPORARY TABLE test_large (id INT NOT NULL, number ' . $type . ')'));

            try {
                static::assertNotFalse($this->db->query("INSERT INTO test_large VALUES (1, {$first}), (2, {$second}), (3, 5), (4, -{$first}), (5, -{$second})"));

                $ids = function (array $where): array {
                    $result = $this->db->select('test_large', $where);
                    static::assertInstanceOf(Result::class, $result);
                    $ids = \array_map('intval', $result->fetchAllColumn('id'));
                    \sort($ids);

                    return $ids;
                };

                static::assertSame([1], $ids(['number' => $first]), $type);
                static::assertSame([2], $ids(['number' => $second]), $type);
                static::assertSame([2, 3, 4, 5], $ids(['number <>' => $first]), $type);
                static::assertSame([1, 3], $ids(['number IN' => [$first, 5]]), $type);
                static::assertSame([1, 3], $ids(['number IN' => [[$first], 5]]), $type);
                static::assertSame([1], $ids(['number IN' => [$first, null]]), $type);
                static::assertSame([4], $ids(['number IN' => [-$first, 6]]), $type);
                static::assertSame([2, 4, 5], $ids(['number NOT IN' => [$first, 5]]), $type);
                static::assertSame(2, $this->db->delete('test_large', ['number IN' => [$second, 5]]), $type);
                static::assertSame([1, 4, 5], $ids(['id >' => 0]), $type);
            } finally {
                $this->db->query('DROP TEMPORARY TABLE test_large');
            }
        }
    }

    public function testTheErrorBoxIsEscapedAndOnlyForLocalRequests()
    {
        // INFO: the HTML is only used outside of the CLI, so this needs a (local) web server
        $socket = \stream_socket_server('tcp://127.0.0.1:0');
        static::assertNotFalse($socket);
        $address = \stream_socket_get_name($socket, false);
        \fclose($socket);

        $process = \proc_open(
            (\PHP_OS_FAMILY === 'Windows' ? '' : 'exec ') . \escapeshellarg(\PHP_BINARY) . ' -S ' . $address . ' ' . \escapeshellarg(__DIR__ . '/fixtures/error_box.php'),
            [['pipe', 'r'], ['file', \PHP_OS_FAMILY === 'Windows' ? 'NUL' : '/dev/null', 'w'], ['file', \PHP_OS_FAMILY === 'Windows' ? 'NUL' : '/dev/null', 'w']],
            $pipes
        );
        static::assertNotFalse($process);

        try {
            $request = static function (string $header = '') use ($address) {
                $context = \stream_context_create(['http' => ['header' => $header, 'timeout' => 5]]);
                for ($i = 0; $i < 100; ++$i) {
                    $html = @\file_get_contents('http://' . $address . '/', false, $context);
                    if ($html !== false) {
                        return $html;
                    }
                    \usleep(50000);
                }

                return false;
            };

            $html = $request();
            static::assertIsString($html);
            static::assertStringContainsString('MYSQL Error:', $html);
            static::assertStringContainsString('&lt;script&gt;alert(&quot;1&quot;)&lt;/script&gt; &#039;', $html);
            static::assertStringNotContainsString('<script>', $html);

            // from a proxy on the same host
            foreach (['X-Forwarded-For: 192.0.2.1', 'X-Real-IP: 192.0.2.1', 'Forwarded: for=192.0.2.1'] as $header) {
                static::assertSame('', $request($header), $header);
            }
        } finally {
            \proc_terminate($process);
            \proc_close($process);
        }
    }

    public function testQueryErrorHandling()
    {
        $this->setUpNonVoid();

        $this->db->close();
        static::assertFalse($this->db->isReady());
        $this->invokeMethod(
            $this->db,
            'queryErrorHandling',
            [
                'DB server has gone away',
                2006,
                'SELECT * FROM ' . $this->tableName . ' WHERE page_id = 1',
            ]
        );
        static::assertTrue($this->db->isReady());
    }

    public function testQuoteString()
    {
        $this->setUpNonVoid();

        $testArray = [
            'NOW()'                                  => '`NOW()`',
            'fooo'                                   => '`fooo`',
            '`fooo'                                  => '`fooo`',
            'fooo`'                                  => '`fooo`',
            '`fooo`'                                 => '`fooo`',
            '``fooo``'                               => '`fooo`',
            '`fo`oo`'                                => '`fo``oo`',
            '``fooo'                                 => '`fooo`',
            '``fooo`'                                => '`fooo`',
            '\'fooo\''                               => '`\\\'fooo\\\'`',
            123                                      => '`123`',
            'κόσμε'                                  => '`κόσμε`',
            '&lt;abcd&gt;\'$1\'(&quot;&amp;2&quot;)' => '`&lt;abcd&gt;\\\'$1\\\'(&quot;&amp;2&quot;)`',
            '&#246;&#228;&#252;'                     => '`&#246;&#228;&#252;`',
        ];

        foreach ($testArray as $before => $after) {
            static::assertSame($after, $this->db->quote_string($before));
        }
    }

    public function testSecure()
    {
        $this->setUpNonVoid();

        // --- object: DateTime

        $date = new DateTimeImmutable('2016-08-15 09:22:18');

        static::assertSame("'" . $date->format('Y-m-d H:i:s') . "'", $this->db->secure($date));

        // --- object: stdClass

        $object = new stdClass();
        $object->bar = 'foo';

        $errorCatch = false;

        try {
            $this->db->secure($object);
        } catch (InvalidArgumentException $e) {
            $errorCatch = true;
        }
        static::assertTrue($errorCatch);

        // --- object: Arrayy

        $object = new Arrayy(['foo', 123, 'öäü']);

        static::assertSame('\'foo,123,öäü\'', $this->db->secure($object));

        // --- 0.0

        static::assertSame(0.0, $this->db->secure(0.0));
        static::assertSame("'0,0'", $this->db->secure('0,0'));

        // --- empty string

        static::assertSame("''", $this->db->secure(''));

        // --- '' string

        static::assertSame("''", $this->db->secure("''"));

        // --- NULL

        $this->db->set_convert_null_to_empty_string(true);
        static::assertSame("''", $this->db->secure(null));

        $this->db->set_convert_null_to_empty_string(false);
        static::assertSame('NULL', $this->db->secure(null));

        // --- array

        $testArray = [
            'NOW()'                                  => 'NOW()',
            'fooo'                                   => '\'fooo\'',
            123                                      => 123,
            'κόσμε'                                  => '\'κόσμε\'',
            '&lt;abcd&gt;\'$1\'(&quot;&amp;2&quot;)' => '\'&lt;abcd&gt;\\\'$1\\\'(&quot;&amp;2&quot;)\'',
            '&#246;&#228;&#252;'                     => '\'&#246;&#228;&#252;\'',
        ];

        foreach ($testArray as $before => $after) {
            static::assertSame($after, $this->db->secure($before));
        }

        static::assertSame('NOW(),\'fooo\',123,\'κόσμε\',\'&lt;abcd&gt;\\\'$1\\\'(&quot;&amp;2&quot;)\',\'&#246;&#228;&#252;\'', $this->db->secure(\array_keys($testArray)));
    }

    public function testSerializable()
    {
        $this->setUpNonVoid();

        $dbSerializable = \serialize($this->db);
        $dbTmp = \unserialize($dbSerializable);
        static::assertTrue($dbTmp->isReady());

        // query - true
        $sql = 'INSERT INTO ' . $this->tableName . "
          SET
            page_template = '1.1',
            page_type = '1'
        ";
        $return = $dbTmp->query($sql);
        static::assertTrue($return > 1);
    }

    public function testTableExists()
    {
        $this->setUpNonVoid();

        $result = $this->db->table_exists($this->tableName);
        static::assertTrue($result);

        // ---------

        $result = $this->db->table_exists('no_table_name');
        static::assertFalse($result);
    }

    public function testTransaction()
    {
        $this->setUpNonVoid();

        $tableName = $this->tableName;

        // --------------------

        static::assertTrue(
            $this->db->transact(
                static function (DB $db) use ($tableName) {
                    return $db->insert(
                        $tableName,
                        [
                            'page_template' => '',
                            'page_type'     => 'foo!',
                        ]
                    );
                }
            )
        );

        // --------------------

        static::assertTrue(
            $this->db->transact(
                static function (DB $db) use ($tableName) {
                    return $db->insert(
                        $tableName,
                        [
                            'page_template' => 'page' . \mt_rand(),
                            'page_type'     => 'foo!',
                        ]
                    );
                }
            )
        );

        // --------------------

        static::assertFalse(
            $this->db->transact(
                static function (DB $db) {
                    /** @noinspection ThrowRawExceptionInspection */
                    throw new \Exception();
                }
            )
        );

        // --------------------

        $this->db->beginTransaction(); // (1)
        static::assertFalse(
            $this->db->transact(
                static function (DB $db) {
                    return $db->beginTransaction(); // (2)
                }
            )
        );
        $this->db->endTransaction();

        // --------------------

        static::assertFalse(
            $this->db->transact(
                static function (DB $db) use ($tableName) {
                    return $db->insert(
                        $tableName,
                        [
                            'page_template_noop' => 'page' . \mt_rand(),
                            'page_type'          => 'foo!',
                        ]
                    );
                }
            )
        );

        // --------------------
    }

    public function testTransactionException()
    {
        $this->setUpNonVoid();

        // start - test a transaction - true
        $beginTransaction = $this->db->beginTransaction();
        static::assertTrue($beginTransaction);

        // start - test a transaction - false
        $beginTransaction = $this->db->beginTransaction();
        static::assertFalse($beginTransaction);

        // reset
        $this->db->endTransaction();
    }

    public function testTransactionFalse()
    {
        $this->setUpNonVoid();

        $data = [
            'page_template' => 'tpl_test_new3',
            'page_type'     => 'öäü',
        ];

        // will return the auto-increment value of the new row
        $resultInsert = $this->db->insert($this->tableName, $data);
        static::assertGreaterThan(1, $resultInsert);

        // start - test a transaction - true
        $beginTransaction = $this->db->beginTransaction();
        static::assertTrue($beginTransaction);

        $data = [
            'page_type' => 'lall',
        ];
        $where = [
            'page_id' => $resultInsert,
        ];
        $this->db->update($this->tableName, $data, $where);

        $data = [
            'page_type' => 'lall',
            'page_lall' => 'öäü',
            // this will produce a mysql-error and a mysqli-rollback via "db->endTransaction()"
        ];
        $where = [
            'page_id' => $resultInsert,
        ];
        $this->db->update($this->tableName, $data, $where);

        // end - test a transaction
        $this->db->endTransaction();

        $where = [
            'page_id' => $resultInsert,
        ];

        $resultSelect = $this->db->select($this->tableName, $where);
        $resultSelectArray = $resultSelect->fetchAllArray();
        static::assertSame('öäü', $resultSelectArray[0]['page_type']);

        $resultSelect = $this->db->select($this->tableName, $where);
        $resultSelectArray = $resultSelect->fetchAllArrayy()->filterBy('page_type', 'öäü')->first();
        static::assertSame('öäü', $resultSelectArray['page_type']);

        $resultSelect = $this->db->select($this->tableName, $where);
        $resultSelectArray = $resultSelect->fetchAllArrayyYield()->filterBy('page_type', 'öäü')->first();
        static::assertSame('öäü', $resultSelectArray['page_type']);

        $resultSelectArray = $resultSelect->fetchAllArrayyYield();
        $value = '';
        /** @noinspection MissingOrEmptyGroupStatementInspection */
        foreach ($resultSelectArray as $key => $value) {
            // nothing
        }
        /** @noinspection MissingOrEmptyGroupStatementInspection */
        foreach ($resultSelectArray as $key => $value) {
            // nothing
        }
        static::assertSame('öäü', $value['page_type']);

        $i = 0;
        $resultSelect = $this->db->select($this->tableName, $where);
        foreach ($resultSelect->fetchAllYield('Foobar') as $tmpResult) {
            $i++;
            static::assertSame('öäü', $tmpResult->page_type);
        }
        static::assertTrue($i > 0);

        $i = 0;
        $resultSelect = $this->db->select($this->tableName, $where);
        foreach ($resultSelect->fetchAllArrayyYield() as $tmpResult) {
            $i++;
            static::assertSame('öäü', $tmpResult['page_type']);
        }
        static::assertTrue($i > 0);

        $i = 0;
        $resultSelect = $this->db->select($this->tableName, $where);
        foreach ($resultSelect->fetchYield('Foobar') as $tmpResult) {
            $i++;
            static::assertSame('öäü', $tmpResult->page_type);
        }
        static::assertTrue($i > 0);

        $i = 0;
        $resultSelect = $this->db->select($this->tableName);
        foreach ($resultSelect->fetchAllYield() as $tmpResult) {
            $i++;
            static::assertNotNull($tmpResult->page_type);
        }
        static::assertTrue($i > 0);

        $i = 0;
        $resultSelect = $this->db->select($this->tableName);
        foreach ($resultSelect->getYield() as $tmpResult) {
            $i++;
            static::assertNotNull($tmpResult->page_type);
        }
        static::assertTrue($i > 0);
    }

    public function testTransactionTrue()
    {
        $this->setUpNonVoid();

        $data = [
            'page_template' => 'tpl_test_new3',
            'page_type'     => 'öäü',
        ];

        // will return the auto-increment value of the new row
        $resultInsert = $this->db->insert($this->tableName, $data);
        static::assertGreaterThan(1, $resultInsert);

        // start - test a transaction
        $this->db->startTransaction();

        $data = [
            'page_type' => 'lall',
        ];
        $where = [
            'page_id' => $resultInsert,
        ];
        $this->db->update($this->tableName, $data, $where);

        $data = [
            'page_type'     => 'lall',
            'page_template' => 'öäü',
        ];
        $where = [
            'page_id' => $resultInsert,
        ];
        $this->db->update($this->tableName, $data, $where);

        // end - test a transaction
        $this->db->endTransaction();

        $where = [
            'page_id' => $resultInsert,
        ];

        $resultSelect = $this->db->select($this->tableName, $where);
        $resultSelectArray = $resultSelect->fetchAllArray();
        static::assertSame('lall', $resultSelectArray[0]['page_type']);
    }

    public function testUtf8Query()
    {
        $this->setUpNonVoid();

        $sql = 'INSERT INTO ' . $this->tableName . "
          SET
            page_template = '" . $this->db->escape(UTF8::urldecode('D%26%23xFC%3Bsseldorf')) . "',
            page_type = '" . $this->db->escape('DÃ¼sseldorf') . "'
        ";
        $return = DB::execSQL($sql);
        if (method_exists($this, 'assertInternalType')) {
            static::assertInternalType('int', $return);
        } else {
            static::assertIsInt($return);
        }
        static::assertTrue($return > 0);

        $data = $this->db->select($this->tableName, 'page_id=' . (int) $return);
        $dataArray = $data->fetchArray();
        static::assertSame('Düsseldorf', $dataArray['page_template']);
        static::assertSame('Düsseldorf', $dataArray['page_type']);
    }
}
